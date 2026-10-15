@extends('layouts.app')

@section('title', 'Contact Us')

@section('content')
    <section class="page-head">
        <div class="container">
            <div class="breadcrumb">
                <a href="{{ route('home') }}">Home</a> <span>/</span> <span>Contact</span>
            </div>
            <h1>Contact Us</h1>
            <p>Questions about a product or your order? We are happy to help.</p>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="two-col">

                <!-- ============ CONTACT DETAILS ============ -->
                <div>
                    <div class="contact-info-grid">
                        <div class="contact-item">
                            <div class="feature-icon">📍</div>
                            <div>
                                <strong>Our Address</strong>
                                <span>TechStore Plaza, Kenyatta Avenue<br>Nairobi, Kenya</span>
                            </div>
                        </div>

                        <div class="contact-item">
                            <div class="feature-icon">📞</div>
                            <div>
                                <strong>Phone Number</strong>
                                <span>+254 700 123 456<br>+254 200 987 654</span>
                            </div>
                        </div>

                        <div class="contact-item">
                            <div class="feature-icon">✉️</div>
                            <div>
                                <strong>Email Address</strong>
                                <span>support@techstore.co.ke<br>sales@techstore.co.ke</span>
                            </div>
                        </div>

                        <div class="contact-item">
                            <div class="feature-icon">🕘</div>
                            <div>
                                <strong>Business Hours</strong>
                                <span>Monday – Friday: 8:00 AM – 6:00 PM<br>
                                      Saturday: 9:00 AM – 4:00 PM<br>
                                      Sunday: Closed</span>
                            </div>
                        </div>
                    </div>

                    <div class="card" style="margin-top:20px;">
                        <h3>Quick Answers</h3>
                        <p class="small" style="color:var(--ink-soft);">
                            <strong>Delivery:</strong> 1–3 working days countrywide.<br>
                            <strong>Payment:</strong> M-Pesa, bank transfer or pay on delivery.<br>
                            <strong>Warranty:</strong> Manufacturer warranty on all electronic products.
                        </p>
                    </div>
                </div>

                <!-- ============ CONTACT FORM ============ -->
                <div class="panel">
                    <h2>Send Us a Message</h2>

                    @if ($errors->any())
                        <div class="alert alert-error">
                            Please correct the highlighted fields below.
                        </div>
                    @endif

                    <form action="{{ route('contact.store') }}" method="post" data-validate novalidate>
                        @csrf

                        <div class="form-grid">
                            <div class="form-group">
                                <label for="cname">Your Name <span class="req">*</span></label>
                                <input class="form-control" type="text" id="cname" name="name"
                                       value="{{ old('name', '') }}" placeholder="Jane Wanjiku" required>
                                @error('name')
                                    <small class="field-error">{{ $message }}</small>
                                @enderror
                            </div>

                            <div class="form-group">
                                <label for="cemail">Email Address <span class="req">*</span></label>
                                <input class="form-control" type="email" id="cemail" name="email"
                                       value="{{ old('email', '') }}" placeholder="jane@example.com" required>
                                @error('email')
                                    <small class="field-error">{{ $message }}</small>
                                @enderror
                            </div>

                            <div class="form-group">
                                <label for="cphone">Phone Number</label>
                                <input class="form-control" type="tel" id="cphone" name="phone"
                                       value="{{ old('phone', '') }}" placeholder="+254 712 345 678">
                                @error('phone')
                                    <small class="field-error">{{ $message }}</small>
                                @enderror
                            </div>

                            <div class="form-group">
                                <label for="csubject">Subject <span class="req">*</span></label>
                                <input class="form-control" type="text" id="csubject" name="subject"
                                       value="{{ old('subject', '') }}" placeholder="Question about an order" required>
                                @error('subject')
                                    <small class="field-error">{{ $message }}</small>
                                @enderror
                            </div>

                            <div class="form-group full">
                                <label for="cmessage">Message <span class="req">*</span></label>
                                <textarea class="form-control" id="cmessage" name="message" rows="6"
                                          placeholder="How can we help you?" required>{{ old('message', '') }}</textarea>
                                @error('message')
                                    <small class="field-error">{{ $message }}</small>
                                @enderror
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary btn-lg" style="margin-top:20px;">Send Message</button>
                    </form>
                </div>

            </div>
        </div>
    </section>
@endsection