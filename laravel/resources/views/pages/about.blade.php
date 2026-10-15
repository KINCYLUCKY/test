@extends('layouts.app')

@section('title', 'About Us')

@section('content')
    <section class="page-head">
        <div class="container">
            <div class="breadcrumb">
                <a href="{{ route('home') }}">Home</a> <span>/</span> <span>About Us</span>
            </div>
            <h1>About TechStore</h1>
            <p>A modern technology shop built around quality products, honest prices and friendly service.</p>
        </div>
    </section>

    <!-- ============ INTRODUCTION ============ -->
    <section class="section">
        <div class="container">
            <div class="two-col">
                <div>
                    <h2 class="section-title">Who We Are</h2>
                    <p style="color:var(--ink-soft);">
                        TechStore is a fictional Kenyan technology company created to demonstrate a complete
                        PHP + MySQL e-commerce catalogue. We imagined a shop that everyday customers,
                        students, SMEs and offices can rely on for their technology needs.
                    </p>
                    <p style="color:var(--ink-soft);">
                        From laptops and smartphones to printers, monitors, storage and networking equipment,
                        our catalogue focuses on products that deliver real value — carefully selected,
                        fairly priced in Kenyan Shillings and supported by a team that actually answers
                        your questions.
                    </p>
                    <p style="color:var(--ink-soft);">
                        Whether you are upgrading your home office, equipping a school computer lab or
                        simply buying a new phone, TechStore makes the process simple: browse, search,
                        add to cart and check out in minutes.
                    </p>

                    <div class="feature-grid" style="grid-template-columns:repeat(2,1fr);margin-top:26px;">
                        <div class="feature-card">
                            <div class="feature-icon">🎯</div>
                            <h3>Our Mission</h3>
                            <p>To make quality technology accessible and affordable for everyone in Kenya,
                               backed by honest advice and dependable after-sales support.</p>
                        </div>
                        <div class="feature-card">
                            <div class="feature-icon">🔭</div>
                            <h3>Our Vision</h3>
                            <p>To become the most trusted online technology store in East Africa,
                               known for simplicity, transparency and customer care.</p>
                        </div>
                    </div>
                </div>

                <div>
                    <div class="card">
                        <h3>Why Customers Choose Us</h3>
                        <ul class="trust-list">
                            <li><strong>Genuine products</strong> — sourced from authorised suppliers and tested before sale.</li>
                            <li><strong>Transparent pricing</strong> — every price is clearly shown in KSh, no hidden charges.</li>
                            <li><strong>Fast delivery</strong> — same-day dispatch in Nairobi and 1–3 days countrywide.</li>
                            <li><strong>Flexible payment</strong> — M-Pesa, bank transfer or pay on delivery.</li>
                            <li><strong>Real support</strong> — a human team ready to help before and after you buy.</li>
                            <li><strong>Warranty & returns</strong> — straightforward warranty handling and easy returns.</li>
                        </ul>
                    </div>

                    <div class="card" style="margin-top:20px;background:linear-gradient(120deg,var(--accent),#4f46e5);border:0;color:#fff;">
                        <h3 style="color:#fff;">Ready to shop?</h3>
                        <p style="color:#dbeafe;">Explore the catalogue and find your next device today.</p>
                        <a href="{{ route('products.index') }}" class="btn" style="background:#fff;color:var(--accent-dark);">Browse Products</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ============ BY THE NUMBERS ============ -->
    <section class="section section-alt">
        <div class="container text-center">
            <h2 class="section-title">TechStore In Numbers</h2>
            <p class="section-sub" style="margin-inline:auto;">A snapshot of what we deliver every day.</p>

            <div class="feature-grid">
                <div class="feature-card"><div class="feature-icon">📦</div><h3>16+ Products</h3><p>A growing catalogue across 8 technology categories.</p></div>
                <div class="feature-card"><div class="feature-icon">🚚</div><h3>Fast Dispatch</h3><p>Orders processed quickly, packed securely and tracked.</p></div>
                <div class="feature-card"><div class="feature-icon">🤝</div><h3>Pay On Delivery</h3><p>Convenient payment options for every customer.</p></div>
                <div class="feature-card"><div class="feature-icon">🛠</div><h3>After-Sales Care</h3><p>Setup help, warranty support and friendly guidance.</p></div>
            </div>
        </div>
    </section>
@endsection