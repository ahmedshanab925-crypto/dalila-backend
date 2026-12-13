<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="{{ asset('img/brand/logo-emblem.png') }}">
    <title>Admin Login — DALILA Scarves</title>
    <link rel="dns-prefetch" href="https://fonts.googleapis.com">
    <link rel="dns-prefetch" href="https://fonts.gstatic.com">
    <link rel="dns-prefetch" href="https://cdn.tailwindcss.com">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet"></noscript>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', '-apple-system', 'BlinkMacSystemFont', 'sans-serif'],
                        serif: ['"Cormorant Garamond"', 'Georgia', 'serif'],
                    }
                }
            }
        }
    </script>
</head>
<body class="min-h-screen bg-[#FAF7F2] text-[#1F2D2A] font-sans antialiased flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-[0_20px_50px_rgba(15,84,77,0.10)] border border-[#E3DFD7] overflow-hidden">
        <div class="bg-[#F3EFE8] border-b border-[#E3DFD7] px-8 py-6 text-center">
            <div class="inline-flex items-center gap-3">
                <img src="{{ asset('img/brand/logo-emblem.png') }}" alt="DALILA" class="h-10 w-auto object-contain">
                <span class="flex flex-col items-center">
                    <span class="font-serif text-3xl font-bold tracking-[0.16em] text-[#0F544D] leading-none uppercase">DALILA</span>
                    <span class="inline-flex items-center gap-1.5 text-[9px] font-semibold tracking-[0.34em] text-[#0F544D] mt-1 uppercase">
                        <span class="w-3 h-[0.75px] bg-[#0F544D]/55"></span>
                        SCARVES
                        <span class="w-3 h-[0.75px] bg-[#0F544D]/55"></span>
                    </span>
                </span>
            </div>
            <h1 class="text-lg font-semibold text-[#1F2D2A] mt-4">DALILA Admin Login</h1>
            <p class="text-xs text-[#64736E] mt-1">Sign in to access your boutique management dashboard.</p>
        </div>

        <form method="POST" action="{{ route('admin.login.submit') }}" class="p-8 space-y-5">
            @csrf

            @if ($errors->any())
                <div class="rounded-xl bg-[#FDECEC] border border-[#FECACA] text-[#DC2626] px-4 py-3 text-sm">
                    {{ $errors->first() }}
                </div>
            @endif

            <div>
                <label for="email" class="block text-sm font-medium text-[#2C4A44] mb-1.5">Email Address</label>
                <input id="email" type="email" name="email" value="{{ old('email', 'admin@dalila.com') }}" required autofocus
                       class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:outline-none transition">
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-[#2C4A44] mb-1.5">Password</label>
                <input id="password" type="password" name="password" required
                       class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:outline-none transition">
            </div>

            <label class="inline-flex items-center gap-2 text-sm text-[#4A5A55]">
                <input type="checkbox" name="remember" value="1" class="rounded border-[#D2CBC0] text-[#0F544D] focus:ring-[#0F544D]">
                Remember me
            </label>

            <button type="submit" class="w-full rounded-full bg-[#0F544D] hover:bg-[#0A3F39] text-white font-semibold py-2.5 text-sm transition shadow-[0_8px_20px_rgba(15,84,77,0.20)]">
                Sign In to Dashboard
            </button>
        </form>
    </div>
</body>
</html>
