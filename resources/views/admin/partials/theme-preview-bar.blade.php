{{-- Injected after <body> by ApplyTheme while a staff member previews a theme. Lives under admin/, which themes cannot override.
     Public pages do not load the Tailwind build, so it is styled inline in the EnergyHost palette. --}}
<div role="region" aria-label="Theme preview" style="position:sticky;top:0;z-index:60;background:#EEF8D0;border-bottom:1px solid #DADDD6;font:14px/1.4 Inter,system-ui,sans-serif;color:#0F1A16">
    <div style="max-width:1280px;margin:0 auto;padding:8px 24px;display:flex;flex-wrap:wrap;align-items:center;gap:8px 16px">
        <p style="margin:0;flex:1;min-width:0">
            Previewing <strong>{{ $theme['name'] }}</strong> <span style="color:#55605B">v{{ $theme['version'] }}</span>.
            Only you see this; visitors get the active theme.
        </p>
        @unless ($active)
            <form method="POST" action="{{ route('admin.themes.activate', $theme['slug']) }}" style="margin:0">
                @csrf
                <button style="border:0;border-radius:999px;background:#0F1A16;color:#fff;font:600 13px Inter,system-ui,sans-serif;padding:7px 14px;cursor:pointer">Activate theme</button>
            </form>
        @endunless
        <a href="{{ route('admin.themes') }}" style="border:1px solid #CFD4CB;border-radius:999px;background:#fff;color:#0F1A16;font-weight:600;font-size:13px;padding:6px 14px;text-decoration:none">All themes</a>
        <a href="{{ request()->fullUrlWithQuery(['preview_theme' => 'off']) }}" style="font-weight:600;color:#1F5C43">Exit preview</a>
    </div>
</div>
