<?php

namespace Tests\Feature;

use App\Models\Entry;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\PharmacyCase;

class MedicineFilterTest extends PharmacyCase
{
    public static function malformed(): iterable
    {
        foreach (['/medicines', '/admin/medicines'] as $path) {
            foreach (['q[]=x', 'category_id[]=1', 'category_id=not-integer', 'q='.str_repeat('x', 121)] as $query) {
                yield [$path.'?'.$query];
            }
        }
        yield ['/admin/medicines?manufacturer[]=x'];
        yield ['/admin/medicines?manufacturer='.str_repeat('x', 121)];
    }

    #[DataProvider('malformed')]
    public function test_invalid_filters_are_rejected(string $url): void
    {
        if (str_starts_with($url, '/admin')) {
            $this->actingAs($this->admin);
        }
        $this->get($url)->assertUnprocessable();
    }

    public function test_normal_and_empty_filters_still_work(): void
    {
        $group = Entry::rows('categories')->create(['name' => 'Care']);
        foreach (['First', 'Second'] as $name) {
            Entry::rows('medicines')->create(['name' => $name, 'category_id' => $group->id, 'prescription' => 'Consult pharmacist', 'manufacturer' => 'Sample', 'active' => 1, 'visible' => 1]);
        }
        $url = '/medicines?q=First&category_id='.$group->id;
        $this->get($url)->assertOk()->assertViewHas('items', fn ($rows) => $rows->total() === 1 && $rows->first()->name === 'First');
        $this->get('/medicines?q=&category_id=')->assertOk();
        $this->actingAs($this->admin)->get('/admin'.$url.'&manufacturer=Sample')->assertOk()
            ->assertViewHas('rows', fn ($rows) => $rows->total() === 1 && $rows->first()->name === 'First');
        $this->get('/admin/medicines?q=&category_id=&manufacturer=')->assertOk();
    }
}
