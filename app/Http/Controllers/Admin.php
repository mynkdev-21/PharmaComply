<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\Entry as E;
use App\Services\Inventory;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class Admin
{
    const READ = ['transactions', 'activity'];

    private function alertData(): array
    {
        $date = today()->toDateString();
        $soon = today()->addDays(60)->toDateString();
        $medicines = E::rows('medicines')->select('id', 'name')->withSum(['batches' => fn ($q) => $q->where('expires', '>', $date)], 'available')->get();
        $batches = Batch::where('available', '>', 0)->where('expires', '<=', $soon)->orderBy('expires')->get();
        $licences = E::rows('licences')->where('expires', '<=', $soon)->orderBy('expires')->get();
        $low = $medicines->filter(fn ($m) => $m->batches_sum_available > 0 && $m->batches_sum_available <= view()->shared('settings')->threshold)->sortBy('batches_sum_available');

        return compact('medicines', 'low', 'batches', 'licences');
    }

    public function alerts(Request $request)
    {
        $data = $this->alertData();
        $filter = $request->query('type', 'all');
        abort_unless(in_array($filter, ['all', 'low', 'expiry'], true), 404);
        $names = $data['medicines']->pluck('name', 'id');

        return view('alerts', $data + compact('filter', 'names'));
    }

    public function dashboard()
    {
        ['medicines' => $medicines, 'low' => $low, 'batches' => $batches, 'licences' => $licences] = $this->alertData();
        $stock = $medicines->map(fn ($m) => (int) $m->batches_sum_available);
        $profile = E::rows('profile')->first();
        $stats = ['Total medicines' => $stock->count(), 'In stock' => $stock->filter()->count(), 'Out of stock' => $stock->filter(fn ($n) => ! $n)->count(), 'Low stock' => $low->count(), 'Categories' => E::rows('categories')->count(), 'Profile complete' => round(100 * count(array_filter($profile->getAttributes(), fn ($v) => ! is_null($v))) / count($profile->getAttributes())).'%'];
        $last = E::rows('transactions')->max('created_at');

        $recent = E::rows('transactions')->latest('id')->limit(6)->get();
        $numbers = Batch::whereKey($recent->pluck('batch_id'))->pluck('number', 'id');

        return view('dashboard', compact('stats', 'batches', 'licences', 'last', 'low', 'recent', 'numbers'));
    }

    public function account(Request $r)
    {
        if ($r->isMethod('get')) {
            return view('account');
        }
        $v = $r->validate(['name' => 'required|string|max:255', 'email' => 'required|email|max:255', 'current_password' => 'required|current_password', 'password' => ['nullable', 'confirmed', 'max:72', Password::min(12)->mixedCase()->numbers()->symbols()]]);
        $r->user()->update(array_filter(collect($v)->except('current_password')->all()));
        if ($r->filled('password')) {
            Auth::logoutOtherDevices($v['password']);
        }
        $r->session()->regenerate();
        E::audit('Account updated');

        return back()->with('notice', 'Account saved');
    }

    public function qr(Request $r)
    {
        $url = rtrim(view()->shared('settings')->public_url, '/').($r->boolean('catalogue') ? '/medicines' : '/pharmacy');
        if (! $r->formatType) {
            return view('qr', compact('url'));
        }
        $svg = $r->formatType === 'svg';
        $result = ($svg ? new SvgWriter : new PngWriter)->write(new QrCode($url, size: 480, margin: 40));

        return response($result->getString(), 200, ['Content-Type' => $result->getMimeType(), 'Content-Disposition' => ($r->download ? 'attachment' : 'inline').'; filename=pharmacy.'.($svg ? 'svg' : 'png')]);
    }

    public function index(Request $r, $table, $id = null)
    {
        $q = E::rows($table);
        abort_if(validator($r->all(), [
            'q' => 'nullable|string|max:120',
            'manufacturer' => 'nullable|string|max:120',
            'category_id' => 'nullable|integer',
        ])->fails(), 422, 'Invalid list filters.');
        $fields = E::fields($table);
        $single = in_array($table, E::SINGLE);
        $readonly = in_array($table, self::READ);
        $edit = $single ? $q->firstOrFail() : ($id === 'new' ? $q->newModelInstance() : ($id ? $q->findOrFail($id) : null));
        if ($edit && $readonly) {
            abort(404);
        }
        if ($r->filled('q')) {
            $q->where(function ($q) use ($fields, $r) {
                foreach ($fields as $k => [$type]) {
                    if (in_array($type, ['string', 'text', 'batches', 'medicines'])) {
                        $q->orWhere($k, 'like', '%'.$r->string('q').'%');
                    }
                }
            });
        }
        if ($table === 'medicines') {
            foreach (['manufacturer', 'category_id'] as $k) {
                if ($r->filled($k)) {
                    $q->where($k, $r->string($k)->toString());
                }
            }
        }
        $rows = $q->orderByDesc('id')->paginate(15)->withQueryString();

        return view('entries', compact('table', 'fields', 'edit', 'readonly', 'rows', 'single'));
    }

    public function save(Request $r, $table, $id = null)
    {
        $q = E::rows($table);
        abort_if(in_array($table, self::READ) || ($table === 'batches' && $id) || (! $id && in_array($table, E::SINGLE)), 403);
        $row = $id ? $q->findOrFail($id) : $q->newModelInstance();
        $data = E::validateData($table, $r->all(), ! $id);
        if ($table === 'system' && (parse_url($data['public_url'], PHP_URL_USER) !== null || parse_url($data['public_url'], PHP_URL_QUERY) !== null || parse_url($data['public_url'], PHP_URL_FRAGMENT) !== null)) {
            return back()->withErrors('Use a website address without credentials, query or fragment.');
        }
        if ($table === 'pages' && in_array(strtolower($data['slug']), ['login', 'admin', 'home', 'pharmacy', 'medicines', 'pharmacists', 'install', 'up', 'asset'])) {
            return back()->withErrors('Reserved page address.');
        }
        if ($table === 'pages' && $id) {
            $data['slug'] = $row->slug;
        }
        try {
            DB::transaction(function () use ($table, $data, $row) {
                if ($table === 'batches') {
                    $row = Inventory::receive($data);
                } else {
                    $row->fill($data)->save();
                }
                E::audit("Saved $table #$row->id", $table === 'licences' ? $row->toJson() : null);
            });
        } catch (UniqueConstraintViolationException) {
            return back()->withErrors('That entry already exists.');
        }

        return redirect("/admin/$table")->with('notice', 'Changes saved');
    }

    public function remove($table, $id)
    {
        abort_if(in_array($table, [...self::READ, ...E::SINGLE, 'batches']), 403);
        $row = E::rows($table)->findOrFail($id);
        abort_if($table === 'pages' && in_array($row->slug, ['about', 'contact', 'privacy', 'terms', 'disclaimer']), 403);
        try {
            DB::transaction(function () use ($row, $table, $id) {
                $row->delete();
                E::audit("Deleted $table #$id", $table === 'licences' ? $row->toJson() : null);
            });
        } catch (QueryException) {
            return back()->withErrors('Linked records exist. Deactivate the medicine or reassign the category.');
        }

        return redirect("/admin/$table")->with('notice', 'Removed');
    }

    public function adjust(Request $r, $id)
    {
        $v = $r->validate(['change' => 'required|integer|between:-100000000,100000000', 'reason' => 'required|string|max:255']);
        Inventory::adjust($id, $v['change'], $v['reason']);
        E::audit("Adjusted batch #$id");

        return back()->with('notice', 'Stock updated');
    }

    public function columns($table)
    {
        abort_unless(in_array($table, ['batches', 'medicines']), 404);

        return array_values(array_diff(array_keys(E::fields($table)), ['image']));
    }

    public function export($table)
    {
        $cols = $this->columns($table);
        if ($table === 'batches') {
            $cols[] = 'available';
        }

        return response()->streamDownload(function () use ($cols, $table) {
            $f = fopen('php://output', 'w');
            fputcsv($f, $cols, ',', '"', '');
            foreach (E::rows($table)->select($cols)->cursor() as $row) {
                fputcsv($f, array_map(fn ($v) => preg_match('/^\s*[=+@-]/', $v ?? '') ? "'".$v : $v, array_values($row->getAttributes())), ',', '"', '');
            }
            fclose($f);
        }, "$table.csv");
    }

    public function import(Request $r, $table)
    {
        $cols = $this->columns($table);
        $r->validate(['csv' => 'required|file|max:2048|mimes:txt,csv']);
        $f = fopen($r->file('csv')->path(), 'r');
        $header = fgetcsv($f, 0, ',', '"', '');
        if ($header !== $cols && ! ($table === 'batches' && $header === [...$cols, 'available'])) {
            return back()->withErrors(['csv' => 'No rows imported. Use the exported column order.']);
        }
        $count = 0;
        try {
            DB::transaction(function () use ($table, $header, $f, &$count) {
                while (($line = fgetcsv($f, 0, ',', '"', '')) !== false) {
                    $raw = array_combine($header, array_map(fn ($v) => $v === '' ? null : $v, $line));
                    $data = E::validateData($table, $raw);
                    if ($table === 'batches') {
                        $b = Inventory::receive($data);
                        if (isset($raw['available'])) {
                            validator($raw, ['available' => 'integer|min:0|max:100000000'])->validate();
                            if ($raw['available'] != $b->purchased) {
                                Inventory::adjust($b->id, $raw['available'] - $b->purchased, 'CSV opening balance');
                            }
                        }
                    } else {
                        E::rows($table)->create($data);
                    }
                    $count++;
                }
                E::audit("Imported $table");
            });
        } catch (ValidationException $error) {
            return back()->withErrors(['csv' => 'No rows imported. Check data row '.($count + 1).'.'] + $error->errors());
        } catch (\ValueError|QueryException) {
            return back()->withErrors(['csv' => 'No rows imported. Check column count, IDs or duplicate batch numbers at data row '.($count + 1).'.']);
        }

        $label = $count === 1 ? Str::singular($table) : $table;

        return back()->with('notice', "Import complete · $count new $label");
    }
}
