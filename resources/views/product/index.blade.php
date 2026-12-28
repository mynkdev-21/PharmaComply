<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
@php
$title='PharmaComply — Free, open-source pharmacy management software';
$description='Manage medicines, stock, batches and expiry alerts, and publish a website for one independent pharmacy. Host PharmaComply on your own server with PHP and MySQL.';
$nav=['features'=>'Features','screenshots'=>'Screenshots','setup'=>'How it works','technology'=>'Technology','documentation'=>'Documentation','faq'=>'FAQ'];
$preview=[
 ['admin','Dashboard','Light dashboard with stock levels, alerts and recent stock movements',1440,900,'layout-dashboard'],
 ['dark','Dark mode','The administration dashboard in dark mode with compact navigation',1440,900,'moon'],
 ['classic','Pharmacy website','Classic Medical public website with a catalogue search and featured medicines',1420,900,'store'],
 ['mobile','Mobile view','Mobile homepage with navigation and medicine search',390,900,'smartphone'],
 ['welcome','Installation','First step of the seven-step installation wizard',1420,900,'mouse-pointer-click']
];
@endphp
<title>{{$title}}</title>
<meta name="description" content="{{$description}}">
<link rel="canonical" href="{{$origin}}/">
<meta property="og:type" content="website">
<meta property="og:site_name" content="PharmaComply">
<meta property="og:title" content="{{$title}}">
<meta property="og:description" content="{{$description}}">
<meta property="og:url" content="{{$origin}}/">
<meta property="og:image" content="{{$origin}}/previews/admin.png">
<meta property="og:image:width" content="1440"><meta property="og:image:height" content="900">
<meta property="og:image:alt" content="{{$preview[0][2]}}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{$title}}"><meta name="twitter:description" content="{{$description}}">
<meta name="twitter:image" content="{{$origin}}/previews/admin.png">
<meta name="twitter:image:alt" content="{{$preview[0][2]}}">
<link rel="stylesheet" href="/app.css">
<noscript><style>html:has(.pc){scroll-behavior:auto!important}.pc-header{position:relative}.pc-menu[open] nav{max-height:65vh}</style></noscript>
</head>
<body class="pc" id="top">
@include('product.symbols')
<a class="pc-skip" href="#main">Skip to content</a>
<header class="pc-header"><div class="pc-wrap">
@include('product.brand')
<nav aria-label="Main navigation" class="pc-links">
@foreach($nav as $id=>$name)<a href="#{{$id}}">{{$name}}</a>@endforeach
</nav>
<a class="pc-get" href="#setup">Get started</a>
@include('product.cta')
<details class="pc-menu"><summary aria-label="Navigation menu"><span></span></summary>
<nav aria-label="Mobile navigation">@foreach($nav as $id=>$name)<a href="#{{$id}}">{{$name}}</a>@endforeach<a href="#installation">Installation</a></nav>
</details>
</div></header>
<main id="main">
<section class="pc-hero">
<svg class="pc-waves" viewBox="0 0 1600 720" preserveAspectRatio="none" aria-hidden="true">
@for($i=0;$i<23;$i++)
<path d="M-80 {{180+12*$i}} C 200 {{175+18*$i}}, 165 {{590-6*$i}}, 580 {{518+9*$i}} C 1130 {{585+7*$i}}, 1290 {{535-12*$i}}, 1680 {{150+15*$i}}"/>
@endfor
</svg>
<div class="pc-wrap">
<div class="pc-kicker"><span></span> Free <b>·</b> Open source <b>·</b> Self-hosted <b>·</b> Single pharmacy</div>
<h1>Pharmacy management.<br><em>Your server. Your control.</em></h1>
<p>Manage medicines, track stock and expiry dates, and publish your pharmacy website with one open-source application.</p>
<div class="pc-actions">
@include('product.cta')
<a class="pc-button secondary" href="#features">Explore features <svg class="lucide" aria-hidden="true"><use href="#pc-arrow-down"/></svg></a>
</div>
<div class="pc-version"><a href="#installation">v{{config('app.version')}}</a> <span>·</span> Release candidate <span>·</span> <a href="/docs/license">MIT license</a></div>
<figure class="pc-stage">
<div class="pc-window">
<div class="pc-chrome"><div><b></b><b></b><b></b></div><span><svg class="lucide" aria-hidden="true"><use href="#pc-lock-keyhole"/></svg> PharmaComply / Dashboard</span><a href="/previews/admin.png" aria-label="Open full-size dashboard screenshot"><svg class="lucide" aria-hidden="true"><use href="#pc-maximize-2"/></svg></a></div>
<img src="/previews/admin.png" width="1440" height="900" alt="{{$preview[0][2]}} with demonstration records" fetchpriority="high">
</div></figure>
</div>
</section>
<section class="pc-wrap pc-section" id="features">
<div class="pc-heading"><div><small>Features</small><h2>One pharmacy.<br>One place to manage it.</h2></div>
<p>PharmaComply connects your stock register to a public pharmacy website. Run both on your own hosting with Laravel and MySQL, and choose what visitors can see.</p></div>
<div class="pc-features">
@foreach([
 ['store','Pharmacy records','Keep your pharmacy profile, opening hours, drug licences and pharmacist registrations together.'],
 ['pill','Medicine catalogue','Group medicines by category, record brand and manufacturer details, and find entries with search and filters.'],
 ['boxes','Stock & batches','Receive batches, adjust counts with a reason and review stock history. See low stock and approaching expiries on the dashboard.'],
 ['panels-top-left','Public website','Publish medicine details, categories and availability alongside pharmacist profiles and contact information in Classic Medical.'],
 ['qr-code','QR posters','Link visitors to your homepage or catalogue. Download a PNG or SVG, or print a poster for the counter.'],
 ['sliders-horizontal','Administration','Review dashboard analytics and audit logs in light or dark mode. Import and export CSVs, manage content, SEO and settings, and create encrypted backups.']
] as [$icon,$label,$copy])
<article><span class="pc-icon"><svg class="lucide" aria-hidden="true"><use href="#pc-{{$icon}}"/></svg></span><h3>{{$label}}</h3><p>{{$copy}}</p></article>
@endforeach
</div>
</section>
<section class="pc-tint" id="screenshots"><div class="pc-wrap pc-section pc-tour">
<div><small>Screenshots</small><h2>See the software up close.</h2><p>Explore real screens from a test installation. Select an image to open it at full size.</p></div>
<fieldset>
<legend class="sr-only">Choose a product screenshot</legend>
@foreach($preview as [$image,$label,$alt,$width,$height,$icon])
<input class="sr-only" type="radio" id="view-{{$image}}" name="screen" @checked($loop->first)>
<label for="view-{{$image}}"><svg class="lucide" aria-hidden="true"><use href="#pc-{{$icon}}"/></svg>{{$label}}<svg class="lucide" aria-hidden="true"><use href="#pc-chevron-right"/></svg></label>
<a class="pc-shot" href="/previews/{{$image}}.png" aria-label="Open full-size screenshot of {{$label}}"><img src="/previews/{{$image}}.png" width="{{$width}}" height="{{$height}}" alt="{{$alt}}" loading="lazy"></a>
@endforeach
</fieldset>
<a class="pc-inline" href="/pharmacy">Visit the pharmacy website <svg class="lucide" aria-hidden="true"><use href="#pc-arrow-up-right"/></svg></a>
</div></section>
<section class="pc-wrap pc-section" id="setup">
<small>How it works</small><h2>From setup to daily use.</h2>
<ol class="pc-steps">
@foreach([
 ['Prepare','Install the PHP dependencies with Composer.','/docs/start#requirements','Requirements'],
 ['Upload','Deploy the prepared files to compatible PHP hosting or a VPS. Point the domain to the public folder and restrict access during setup.','/docs/shared-hosting','Hosting guide'],
 ['Install','Open your domain and complete the seven-step browser wizard with an empty MySQL 8 database.','/docs/installation','Installation guide'],
 ['Start managing','Sign in, review your pharmacy details, add medicines and receive your first batch.','/docs/start','First-day checklist']
] as [$heading,$copy,$href,$text])
<li><span>0{{$loop->iteration}}</span><h3>{{$heading}}</h3><p>{{$copy}}</p><a class="pc-inline" href="{{$href}}">{{$text}} <svg class="lucide" aria-hidden="true"><use href="#pc-arrow-right"/></svg></a></li>
@endforeach
</ol></section>
<section class="pc-ownership"><div class="pc-wrap pc-section">
<div><small>Self-hosted by design</small><h2>You choose where your pharmacy runs.</h2><p>Each installation serves one pharmacy. Choose your hosting provider, deploy on your schedule and decide who maintains the system.</p>
<a class="pc-inline" href="/docs/license">Read the MIT license <svg class="lucide" aria-hidden="true"><use href="#pc-arrow-up-right"/></svg></a></div>
<ul>
@foreach([
 ['server','Your hosting','Use a compatible hosting account or VPS that you manage.'],
 ['database','Your database','Connect your own MySQL database for one pharmacy.'],
 ['hard-drive','Your data','Set your own backup schedule and keep recovery copies off-site.'],
 ['code-xml','Open source','Inspect and adapt the application under the MIT license.'],
 ['wallet','No required subscription','PharmaComply is free. Hosting, domains and maintenance may cost extra.']
] as [$icon,$heading,$text])
<li><svg class="lucide" aria-hidden="true"><use href="#pc-{{$icon}}"/></svg><div><h3>{{$heading}}</h3><p>{{$text}}</p></div></li>
@endforeach
</ul></div></section>
<section id="technology" class="pc-wrap pc-section">
<small>Technology</small><h2>Built on familiar tools.</h2>
<ul class="pc-stack">@foreach(['Laravel 12'=>'Framework','PHP 8.2+'=>'Runtime','MySQL 8'=>'Database','Blade'=>'Templates','Tailwind CSS'=>'Styling','Alpine.js'=>'Interactions'] as $tech=>$role)<li><strong>{{$tech}}</strong>{{$role}}</li>@endforeach</ul>
<div class="pc-req"><div><h3>System requirements</h3><p>Check your hosting plan before uploading. Live cPanel compatibility has not been verified.</p><a class="pc-inline" href="/docs/installation">Full checklist <svg class="lucide" aria-hidden="true"><use href="#pc-arrow-right"/></svg></a></div>
<dl>
<dt>Server</dt><dd>PHP 8.2 or newer and MySQL 8 with InnoDB on compatible PHP hosting or a VPS. Use HTTPS in production.</dd>
<dt>Extensions</dt><dd>PDO MySQL, GD with PNG, ctype, curl, DOM, fileinfo, filter, hash, mbstring, OpenSSL, PCRE, session, tokenizer and XML.</dd>
<dt>Permissions</dt><dd>Allow PHP to write to <code>storage</code> and <code>bootstrap/cache</code>. Serve only the <code>public</code> directory.</dd>
<dt>Uploads</dt><dd>Enable file uploads. The installation guide recommends at least 5 MB per file and 10 MB per POST.</dd>
</dl></div>
</section>
<section id="documentation" class="pc-tint"><div class="pc-wrap pc-section"><small>Documentation</small><h2>Guides for running your pharmacy.</h2>
<div class="pc-guides">@foreach($guides as $id=>[$file,$label,$icon])
<a href="/docs/{{$id}}"><svg class="lucide" aria-hidden="true"><use href="#pc-{{$icon}}"/></svg>{{$label}}<svg class="lucide" aria-hidden="true"><use href="#pc-arrow-up-right"/></svg></a>
@endforeach</div>
</div></section>
<section class="pc-wrap pc-section pc-faq" id="faq">
<div><small>FAQ</small><h2>Common questions</h2></div>
<div>
@foreach([
'Is PharmaComply free?'=>'Yes. There is no software charge. You cover your own hosting, domain and maintenance costs.',
'Is PharmaComply open source?'=>'Yes. The MIT license lets you inspect, modify and redistribute the source while retaining its license notice.',
'Is it self-hosted?'=>'Yes. You install it on your own server or hosting account and maintain the application and database.',
'Does it require a monthly subscription?'=>'No. You do not need a PharmaComply subscription to run the application.',
'Can I install it on shared hosting?'=>'Yes, if the host provides the required PHP extensions, MySQL 8, writable storage and a safe public document root.',
'Does it support cPanel?'=>'The shared hosting guide includes a cPanel workflow. It has not been verified on a live cPanel host. Confirm requirements with your provider first.',
'Does one installation support multiple pharmacies?'=>'No. Each installation manages one pharmacy. Separate pharmacies need separate installations and databases.',
'Which database does it use?'=>'MySQL 8 with InnoDB. Use a new, empty database with a dedicated database user.',
'How do I install PharmaComply?'=>'Prepare the application outside the web root, expose only the public directory and restrict access. Open your domain, complete the seven steps and confirm the installer is locked before publishing.',
'How do I back up my data?'=>'Use Backups in the dashboard to create and download an encrypted snapshot. Separately save a full database export, uploads, code, configuration and the original encryption key. Test recovery on an isolated host.',
'Can I customize the public pharmacy website?'=>'Yes. Edit the pharmacy profile, logo, contact visibility, page content, published medicines and SEO settings. Classic Medical is the bundled theme.',
'What are the minimum system requirements?'=>'PHP 8.2+, the listed PHP extensions, MySQL 8, file uploads and writable storage and cache directories. Use HTTPS for a public site.'
] as $question=>$answer)
<details><summary>{{$question}}</summary><p>{{$answer}}</p></details>
@endforeach
</div></section>
<section id="installation" class="pc-download">
<div class="pc-wrap"><small>Release candidate · v{{config('app.version')}}</small>
<h2>Take control of your pharmacy operations.</h2>
<p>Review the installation requirements for your hosting environment.</p>
<div class="pc-actions">@include('product.cta')</div>
<div class="pc-files"><a href="/docs/license">MIT license</a><a href="/docs/changes">Changelog</a></div>
</div></section>
</main>
<footer class="pc-wrap pc-footer"><div>@include('product.brand')<p>Open-source software for independent pharmacies.</p></div>
<nav aria-label="Footer"><a href="#features">Features</a><a href="#documentation">Documentation</a><a href="#installation">Installation</a><a href="/docs/license">License</a><a href="/docs/changes">Changelog</a><a href="/docs/recovery">Data &amp; backups</a></nav>
<div>PharmaComply v{{config('app.version')}} · Release candidate</div></footer>
<script>
document.addEventListener('DOMContentLoaded',()=>{
 const menu=document.querySelector('.pc-menu');
 document.addEventListener('keydown',e=>{
  if(e.key==='Escape' && menu.open){menu.open=false;menu.querySelector('summary').focus()}
 });
 document.addEventListener('click',e=>{if(!menu.contains(e.target)||e.target.closest('a'))menu.open=false});
 if('IntersectionObserver' in window){
  const links=document.querySelectorAll('.pc-links a');
  const watcher=new IntersectionObserver(entries=>{
   for(const item of entries)if(item.isIntersecting)links.forEach(a=>{
    if(a.hash==='#'+item.target.id)a.setAttribute('aria-current','location');else a.removeAttribute('aria-current');
   });
  },{rootMargin:'-15% 0px -68% 0px'});
  document.querySelectorAll('main section').forEach(el=>watcher.observe(el));
 }

});
</script>
</body></html>
