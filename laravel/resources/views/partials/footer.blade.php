<footer class="site-footer">
    <div class="container footer-grid">

        {{-- Brand + blurb --}}
        <div class="footer-col">
            <a href="{{ route('home') }}" class="brand brand-footer">
                <span class="brand-mark">T</span>
                <span class="brand-name">Tech<strong>Store</strong></span>
            </a>
            <p>Quality technology products at honest prices. Laptops, phones, accessories and more, delivered across Kenya.</p>
            <div class="social-links">
                <a href="#" aria-label="Facebook">Fb</a>
                <a href="#" aria-label="Twitter">X</a>
                <a href="#" aria-label="Instagram">Ig</a>
                <a href="#" aria-label="LinkedIn">In</a>
            </div>
        </div>

        {{-- Quick links --}}
        <div class="footer-col">
            <h4>Quick Links</h4>
            <ul>
                <li><a href="{{ route('home') }}">Home</a></li>
                <li><a href="{{ route('products.index') }}">Products</a></li>
                <li><a href="{{ route('home') }}#categories">Categories</a></li>
                <li><a href="{{ route('about') }}">About Us</a></li>
                <li><a href="{{ route('contact.create') }}">Contact</a></li>
            </ul>
        </div>

        {{-- Categories (read from the database) --}}
        <div class="footer-col">
            <h4>Shop By Category</h4>
            <ul>
                @forelse ($navCategories ?? collect() as $navCategory)
                    <li>
                        <a href="{{ route('products.index', ['category' => $navCategory->id]) }}">
                            {{ $navCategory->name }}
                        </a>
                    </li>
                @empty
                    <li><a href="{{ route('products.index') }}">All Products</a></li>
                @endforelse
            </ul>
        </div>

        {{-- Contact --}}
        <div class="footer-col">
            <h4>Contact</h4>
            <ul class="footer-contact">
                <li>Kenyatta Avenue, Nairobi, Kenya</li>
                <li>+254 700 123 456</li>
                <li>support@techstore.co.ke</li>
                <li>Mon - Sat: 8:00 AM - 6:00 PM</li>
            </ul>
        </div>
    </div>

    <div class="footer-bottom">
        <div class="container">
            <p>&copy; {{ now()->year }} TechStore. All rights reserved. | Fictional demo website</p>
        </div>
    </div>
</footer>