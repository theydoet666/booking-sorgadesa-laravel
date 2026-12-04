<div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
    <div class="lg:col-span-8">
        <x-glass-card>
            <h2 class="font-serif text-lg font-bold text-court-green pb-3 mb-4 border-b border-chalk-line">Teks &amp; Tautan Landing Page</h2>
            <form method="POST" action="{{ route('admin.settings.konten') }}" class="space-y-4">
                @csrf @method('PUT')
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold mb-1">Hero Badge</label>
                        <input type="text" name="hero_badge" value="{{ old('hero_badge', $settings['hero_badge']) }}" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Hero Title</label>
                        <input type="text" name="hero_title" value="{{ old('hero_title', $settings['hero_title']) }}" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Hero Sub Badge</label>
                        <input type="text" name="hero_sub_badge" value="{{ old('hero_sub_badge', $settings['hero_sub_badge']) }}" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Hero Sub Title</label>
                        <input type="text" name="hero_sub_title" value="{{ old('hero_sub_title', $settings['hero_sub_title']) }}" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Hero Description</label>
                    <textarea name="hero_desc" rows="2" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">{{ old('hero_desc', $settings['hero_desc']) }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Hero Background URL (atau unggah di panel kanan)</label>
                    <input type="text" name="hero_bg_image" value="{{ old('hero_bg_image', $settings['hero_bg_image']) }}" class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-chalk-line">
                    <input type="text" name="court_badge" value="{{ old('court_badge', $settings['court_badge']) }}" required class="rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm" placeholder="Court Badge">
                    <input type="text" name="court_title" value="{{ old('court_title', $settings['court_title']) }}" required class="rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm" placeholder="Court Title">
                    <input type="text" name="schedule_badge" value="{{ old('schedule_badge', $settings['schedule_badge']) }}" required class="rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm" placeholder="Schedule Badge">
                    <input type="text" name="schedule_title" value="{{ old('schedule_title', $settings['schedule_title']) }}" required class="rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm" placeholder="Schedule Title">
                    <input type="text" name="gallery_badge" value="{{ old('gallery_badge', $settings['gallery_badge']) }}" required class="rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm" placeholder="Gallery Badge">
                    <input type="text" name="gallery_title" value="{{ old('gallery_title', $settings['gallery_title']) }}" required class="rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm" placeholder="Gallery Title">
                    <input type="text" name="testimonial_badge" value="{{ old('testimonial_badge', $settings['testimonial_badge']) }}" required class="rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm" placeholder="Testimonial Badge">
                    <input type="text" name="testimonial_title" value="{{ old('testimonial_title', $settings['testimonial_title']) }}" required class="rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm" placeholder="Testimonial Title">
                    <input type="text" name="contact_badge" value="{{ old('contact_badge', $settings['contact_badge']) }}" required class="rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm" placeholder="Contact Badge">
                    <input type="text" name="contact_title" value="{{ old('contact_title', $settings['contact_title']) }}" required class="rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm" placeholder="Contact Title">
                </div>
                <textarea name="contact_desc" rows="2" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">{{ old('contact_desc', $settings['contact_desc']) }}</textarea>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2 border-t border-chalk-line">
                    <input type="text" name="sosmed_instagram" value="{{ old('sosmed_instagram', $settings['sosmed_instagram']) }}" placeholder="Instagram URL" class="rounded-xl border border-chalk-line bg-white px-3 py-2 text-xs">
                    <input type="text" name="sosmed_facebook" value="{{ old('sosmed_facebook', $settings['sosmed_facebook']) }}" placeholder="Facebook URL" class="rounded-xl border border-chalk-line bg-white px-3 py-2 text-xs">
                    <input type="text" name="sosmed_google_maps" value="{{ old('sosmed_google_maps', $settings['sosmed_google_maps']) }}" placeholder="Google Maps URL" class="rounded-xl border border-chalk-line bg-white px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Google Maps Embed URL / Iframe</label>
                    <input type="text" name="google_maps_iframe" value="{{ old('google_maps_iframe', $settings['google_maps_iframe']) }}" class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-xs font-mono">
                </div>

                <button type="submit" class="rounded-xl bg-court-green px-5 py-2.5 text-sm font-semibold text-shuttle-cream">Simpan Konten Landing</button>
            </form>
        </x-glass-card>
    </div>

    <div class="lg:col-span-4">
        <x-glass-card>
            <h3 class="font-serif text-base font-bold text-court-green mb-3">Unggah Gambar Latar Hero</h3>
            @if (!empty($settings['hero_bg_image']))
                <img src="{{ $settings['hero_bg_image'] }}" alt="Hero Preview" class="mb-3 h-36 w-full rounded-xl object-cover border border-chalk-line">
            @endif
            <form method="POST" action="{{ route('admin.settings.hero') }}" enctype="multipart/form-data" class="space-y-3">
                @csrf
                <input type="file" name="hero" accept=".jpg,.jpeg,.png,.webp" required class="block w-full text-xs">
                <button type="submit" class="w-full rounded-xl bg-rattan-gold px-4 py-2 text-xs font-semibold text-white">Unggah Gambar Hero</button>
            </form>
        </x-glass-card>
    </div>
</div>
