@php
    $hero     = $sections->get('hero')?->content ?? [];
    $about    = $sections->get('about')?->content;
    $menu     = $sections->get('menu')?->content;
    $services = $sections->get('services')?->content;
    $hours    = $sections->get('hours')?->content;
    $contact  = $sections->get('contact')?->content ?? [];

    $about    = ($about && (! empty($about['paragraphs']) || ! empty($about['highlights']))) ? $about : null;
    $menu     = ($menu && ! empty($menu['items'])) ? $menu : null;
    $services = ($services && (! empty($services['services']) || ! empty($services['specialties']))) ? $services : null;
    $hours    = ($hours && ! empty($hours['rows'])) ? $hours : null;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $site->business_name }}{{ $site->city ? ' · ' . $site->city : '' }}</title>
    <style>
        :root { --accent: #0f766e; --ink: #1f2937; --muted: #6b7280; --soft: #f3f4f6; --line: #e5e7eb; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: Georgia, 'Times New Roman', serif; color: var(--ink); line-height: 1.65; }
        h1, h2, h3, nav, .btn, .price { font-family: Arial, Helvetica, sans-serif; }
        a { color: var(--accent); }
        .wrap { max-width: 980px; margin: 0 auto; padding: 0 20px; }
        .preview-bar { background: #111827; color: #fff; padding: 10px 20px; font: 14px Arial, sans-serif; }
        .preview-bar a { color: #93c5fd; margin-left: 12px; }
        .preview-bar .warn { color: #fcd34d; margin-top: 4px; }
        nav { background: #fff; border-bottom: 1px solid var(--line); position: sticky; top: 0; z-index: 5; }
        nav .wrap { display: flex; justify-content: space-between; align-items: center; gap: 16px; padding-top: 14px; padding-bottom: 14px; flex-wrap: wrap; }
        nav .brand { font-weight: bold; font-size: 18px; color: var(--ink); text-decoration: none; }
        nav .links a { margin-left: 16px; font-size: 14px; text-decoration: none; }
        .hero { background: var(--accent); color: #fff; text-align: center; padding: 88px 0; }
        .hero h1 { font-size: 44px; line-height: 1.15; margin: 0 0 14px; }
        .hero p { font-size: 19px; max-width: 620px; margin: 0 auto 26px; opacity: .95; }
        .btn { display: inline-block; padding: 12px 24px; border-radius: 6px; background: #fff; color: var(--accent); font-weight: bold; text-decoration: none; margin: 4px; }
        .btn.ghost { background: transparent; color: #fff; border: 1px solid #fff; }
        section { padding: 56px 0; }
        section.alt { background: var(--soft); }
        h2 { font-size: 28px; margin: 0 0 22px; }
        .cards { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 14px; }
        .card { background: #fff; border: 1px solid var(--line); border-radius: 8px; padding: 14px 16px; }
        .card h3 { margin: 0 0 4px; font-size: 17px; display: flex; justify-content: space-between; gap: 10px; }
        .card p { margin: 0; color: var(--muted); font-size: 14px; }
        .price { color: var(--accent); white-space: nowrap; }
        ul.ticks { padding-left: 20px; }
        .two { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 28px; }
        table.hours { width: 100%; max-width: 460px; border-collapse: collapse; }
        table.hours td { padding: 9px 4px; border-bottom: 1px solid var(--line); }
        table.hours td:last-child { text-align: right; }
        footer { text-align: center; color: var(--muted); font: 14px Arial, sans-serif; padding: 28px 0; border-top: 1px solid var(--line); }
    </style>
</head>
<body>
    @if ($preview ?? false)
        <div class="preview-bar">
            Private preview. Not published yet.
            <a href="{{ route('sites.review', $site) }}">Back to review</a>
            <a href="{{ route('sites.show', $site) }}">Your sources</a>
            @foreach ((array) session('warnings', []) as $warning)
                <div class="warn">{{ $warning }}</div>
            @endforeach
        </div>
    @endif

    <nav>
        <div class="wrap">
            <a class="brand" href="#top">{{ $site->business_name }}</a>
            <div class="links">
                @if ($about) <a href="#about">About</a> @endif
                @if ($menu) <a href="#menu">Menu</a> @endif
                @if ($services) <a href="#services">Services</a> @endif
                @if ($hours) <a href="#hours">Hours</a> @endif
                <a href="#contact">Contact</a>
            </div>
        </div>
    </nav>

    <header class="hero" id="top">
        <div class="wrap">
            <h1>{{ $hero['headline'] ?? $site->business_name }}</h1>
            <p>{{ $hero['subheadline'] ?? '' }}</p>
            @if (! empty($contact['phone']))
                <a class="btn" href="tel:{{ preg_replace('/[^\d+]/', '', $contact['phone']) }}">Call us</a>
            @endif
            @if ($menu)
                <a class="btn ghost" href="#menu">See the menu</a>
            @endif
        </div>
    </header>

    @if ($about)
        <section id="about">
            <div class="wrap">
                <h2>About us</h2>
                    @foreach ($hours['rows'] as $row)
                        @if ($row['label'] !== '')
                            <tr><td>{{ $row['label'] }}</td><td>{{ $row['value'] }}</td></tr>
                        @else
                            <tr><td colspan="2" style="text-align:left">{{ $row['value'] }}</td></tr>
                        @endif
                    @endforeach
                @if (! empty($about['highlights']))
                    <ul class="ticks">
                        @foreach ($about['highlights'] as $highlight)
                            <li>{{ $highlight }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>
    @endif

    @if ($menu)
        <section id="menu" class="alt">
            <div class="wrap">
                <h2>Menu</h2>
                <div class="cards">
                    @foreach ($menu['items'] as $item)
                        <div class="card">
                            <h3>
                                <span>{{ $item['name'] }}</span>
                                @if (! empty($item['price'])) <span class="price">{{ $item['price'] }}</span> @endif
                            </h3>
                            @if (! empty($item['description'])) <p>{{ $item['description'] }}</p> @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($services)
        <section id="services">
            <div class="wrap two">
                @if (! empty($services['services']))
                    <div>
                        <h2>Services</h2>
                        <ul class="ticks">
                            @foreach ($services['services'] as $service) <li>{{ $service }}</li> @endforeach
                        </ul>
                    </div>
                @endif
                @if (! empty($services['specialties']))
                    <div>
                        <h2>Our specialties</h2>
                        <ul class="ticks">
                            @foreach ($services['specialties'] as $specialty) <li>{{ $specialty }}</li> @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </section>
    @endif

    @if ($hours)
        <section id="hours" class="alt">
            <div class="wrap">
                <h2>Opening hours</h2>
                <table class="hours">
                    @foreach ($hours['rows'] as $row)
                        <tr><td>{{ $row['label'] }}</td><td>{{ $row['value'] }}</td></tr>
                    @endforeach
                </table>
            </div>
        </section>
    @endif

    <section id="contact">
        <div class="wrap">
            <h2>Contact</h2>
            @if (! empty($contact['phone']))
                <p>Phone: <a href="tel:{{ preg_replace('/[^\d+]/', '', $contact['phone']) }}">{{ $contact['phone'] }}</a></p>
            @endif
            @if (! empty($contact['email']))
                <p>Email: <a href="mailto:{{ $contact['email'] }}">{{ $contact['email'] }}</a></p>
            @endif
            @if (! empty($contact['address']))
                <p>Address: {{ $contact['address'] }}</p>
            @elseif (! empty($contact['location']))
                <p>Location: {{ $contact['location'] }}</p>
            @endif
        </div>
    </section>

    <footer>&copy; {{ date('Y') }} {{ $site->business_name }}</footer>
</body>
</html>