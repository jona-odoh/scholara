<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Scholara — One System. Every School.</title>
    <meta name="description" content="Admissions, Fees, Exams, Attendance, HR, Library, Hostel, Transport — for Nursery, Primary, Secondary, University, Vocational, Islamic, Montessori & Special Needs.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Sora:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
    <style>
        :root {
            --indigo: #1A1B4B;
            --indigo-light: #2b2d73;
            --gold: #E9B44C;
            --gold-dark: #c99228;
            --bg: #F8F7FF;
            --surface: #ffffff;
            --text: #0f172a;
            --muted: #475569;
            --border: #e2e8f0;
        }
        * { box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body { margin: 0; font-family: 'Inter', system-ui, -apple-system, sans-serif; background: var(--bg); color: var(--text); line-height: 1.6; }
        h1, h2, h3, h4 { font-family: 'Sora', system-ui, sans-serif; color: var(--indigo); margin-top: 0; }
        a { text-decoration: none; color: inherit; }
        .container { max-width: 1160px; margin: 0 auto; padding: 0 1.25rem; }

        /* Navbar */
        .nav { background: var(--surface); border-bottom: 1px solid var(--border); position: sticky; top: 0; z-index: 50; }
        .nav-inner { display: flex; align-items: center; justify-content: space-between; padding: 0.9rem 0; gap: 1rem; flex-wrap: wrap; }
        .logo { font-family: 'Sora', sans-serif; font-weight: 800; font-size: 1.35rem; color: var(--indigo); display: flex; align-items: center; gap: 0.5rem; }
        .logo i { color: var(--gold); }
        .nav-links { display: flex; align-items: center; gap: 1.35rem; font-size: 0.92rem; font-weight: 500; color: var(--muted); flex-wrap: wrap; }
        .nav-links a:hover { color: var(--indigo); }
        .nav-actions { display: flex; align-items: center; gap: 0.65rem; }

        /* Buttons */
        .btn { display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem; padding: 0.7rem 1.35rem; border-radius: 0.6rem; font-weight: 600; font-size: 0.92rem; transition: opacity 0.15s ease; }
        .btn:hover { opacity: 0.92; }
        .btn-primary { background: var(--indigo); color: #ffffff; }
        .btn-gold { background: var(--gold); color: var(--indigo); font-weight: 700; }
        .btn-outline { border: 1.5px solid var(--indigo); color: var(--indigo); background: transparent; }
        .btn-outline-light { border: 1.5px solid rgba(255,255,255,0.65); color: #ffffff; background: transparent; }

        /* Hero */
        .hero { background: linear-gradient(135deg, var(--indigo) 0%, var(--indigo-light) 100%); color: #ffffff; padding: 5rem 0 4.5rem; border-bottom: 5px solid var(--gold); }
        .hero-inner { max-width: 820px; margin: 0 auto; text-align: center; }
        .hero-badge { display: inline-flex; align-items: center; gap: 0.45rem; background: rgba(233,180,76,0.16); color: var(--gold); border: 1px solid rgba(233,180,76,0.45); border-radius: 999px; padding: 0.35rem 0.95rem; font-size: 0.82rem; font-weight: 600; margin-bottom: 1.25rem; }
        .hero h1 { color: #ffffff; font-size: clamp(2.15rem, 5vw, 3.35rem); line-height: 1.15; margin-bottom: 1.15rem; }
        .hero p { font-size: 1.08rem; color: #e2e8f0; margin: 0 auto 2rem; max-width: 720px; }
        .hero-ctas { display: flex; justify-content: center; gap: 0.9rem; flex-wrap: wrap; }

        /* School Types Strip */
        .types-strip { background: var(--surface); border-bottom: 1px solid var(--border); padding: 1.15rem 0; }
        .types-list { display: flex; align-items: center; justify-content: center; flex-wrap: wrap; gap: 0.75rem 1.25rem; font-size: 0.88rem; font-weight: 600; color: var(--indigo); }
        .types-list span { display: inline-flex; align-items: center; gap: 0.4rem; }
        .types-list i { color: var(--gold-dark); font-size: 0.75rem; }

        /* Sections */
        section.band { padding: 4.25rem 0; }
        section.band-white { background: var(--surface); border-top: 1px solid var(--border); border-bottom: 1px solid var(--border); }
        .section-head { text-align: center; max-width: 680px; margin: 0 auto 2.75rem; }
        .section-head h2 { font-size: clamp(1.6rem, 3.2vw, 2.2rem); margin-bottom: 0.6rem; }
        .section-head p { color: var(--muted); margin: 0; }

        /* 12-Feature Grid */
        .features-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.25rem; }
        .feature-card { background: var(--surface); border: 1px solid var(--border); border-radius: 0.9rem; padding: 1.4rem; transition: border-color 0.15s ease; }
        .feature-card:hover { border-color: var(--gold); }
        .feature-icon { width: 42px; height: 42px; border-radius: 0.65rem; background: rgba(26,27,75,0.08); color: var(--indigo); display: flex; align-items: center; justify-content: center; font-size: 1.1rem; margin-bottom: 0.9rem; }
        .feature-card h3 { font-size: 1.02rem; margin-bottom: 0.35rem; }
        .feature-card p { font-size: 0.88rem; color: var(--muted); margin: 0; }

        /* Pricing */
        .pricing-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1.25rem; align-items: stretch; }
        .plan-card { background: var(--surface); border: 1.5px solid var(--border); border-radius: 1rem; padding: 1.75rem 1.4rem; display: flex; flex-direction: column; justify-content: space-between; }
        .plan-card.featured { border-color: var(--gold); box-shadow: 0 12px 30px rgba(26,27,75,0.1); position: relative; }
        .plan-tag { position: absolute; top: -12px; right: 16px; background: var(--gold); color: var(--indigo); font-size: 0.72rem; font-weight: 800; padding: 0.25rem 0.7rem; border-radius: 999px; text-transform: uppercase; letter-spacing: 0.04em; }
        .plan-price { font-family: 'Sora', sans-serif; font-size: 1.85rem; font-weight: 800; color: var(--indigo); margin: 0.5rem 0; }
        .plan-price span { font-size: 0.85rem; font-weight: 500; color: var(--muted); }
        .plan-list { list-style: none; padding: 0; margin: 1.1rem 0 1.5rem; font-size: 0.88rem; color: var(--muted); }
        .plan-list li { display: flex; align-items: center; gap: 0.55rem; padding: 0.35rem 0; }
        .plan-list i { color: #16a34a; font-size: 0.82rem; }

        /* Testimonials */
        .testimonials-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem; }
        .quote-card { background: var(--surface); border: 1px solid var(--border); border-left: 4px solid var(--gold); border-radius: 0.85rem; padding: 1.4rem; }
        .quote-card p { font-size: 0.92rem; color: var(--text); margin: 0 0 1rem; }
        .quote-author { font-size: 0.84rem; font-weight: 700; color: var(--indigo); }
        .quote-role { font-size: 0.78rem; color: var(--muted); }

        /* FAQ */
        .faq-list { max-width: 780px; margin: 0 auto; display: grid; gap: 0.85rem; }
        .faq-item { background: var(--surface); border: 1px solid var(--border); border-radius: 0.75rem; padding: 1.1rem 1.25rem; }
        .faq-item summary { font-family: 'Sora', sans-serif; font-weight: 600; color: var(--indigo); cursor: pointer; list-style: none; display: flex; justify-content: space-between; align-items: center; }
        .faq-item p { margin: 0.75rem 0 0; font-size: 0.9rem; color: var(--muted); }

        /* Footer */
        footer { background: var(--indigo); color: #cbd5e1; padding: 3rem 0 2rem; border-top: 4px solid var(--gold); }
        .footer-inner { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1.25rem; }
        .footer-links { display: flex; gap: 1.25rem; flex-wrap: wrap; font-size: 0.88rem; }
        .footer-links a:hover { color: var(--gold); }
        .footer-copy { margin-top: 1.75rem; padding-top: 1.25rem; border-top: 1px solid rgba(255,255,255,0.12); font-size: 0.82rem; color: #94a3b8; display: flex; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem; }

        @media (max-width: 640px) {
            .nav-links { display: none; }
            .hero { padding: 3.5rem 0 3rem; }
        }
    </style>
</head>
<body>
    <header class="nav">
        <div class="container nav-inner">
            <a href="/" class="logo">
                <i class="fa-solid fa-graduation-cap"></i>
                <span>Scholara</span>
            </a>
            <nav class="nav-links" aria-label="Primary Navigation">
                <a href="#features">Features</a>
                <a href="#school-types">School Types</a>
                <a href="#pricing">Pricing</a>
                <a href="#faq">FAQ</a>
                <a href="/scholara-demo">Live Demo</a>
            </nav>
            <div class="nav-actions">
                <a href="/portal/login" class="btn btn-outline">Login</a>
                <a href="/register-school" class="btn btn-gold">Start Free Trial</a>
            </div>
        </div>
    </header>

    <section class="hero">
        <div class="container hero-inner">
            <div class="hero-badge">
                <i class="fa-solid fa-shield-halved"></i>
                <span>Multi-Tenant School Management Platform</span>
            </div>
            <h1>One System. Every School.</h1>
            <p>
                Admissions, Fees, Exams, Attendance, HR, Library, Hostel, Transport &mdash;
                for Nursery, Primary, Secondary, University, Vocational, Islamic, Montessori &amp; Special Needs.
            </p>
            <div class="hero-ctas">
                <a href="/register-school" class="btn btn-gold">
                    <i class="fa-solid fa-rocket"></i>
                    Start Free Trial
                </a>
                <a href="/scholara-demo" class="btn btn-outline-light">
                    <i class="fa-solid fa-display"></i>
                    View Demo
                </a>
            </div>
        </div>
    </section>

    <div class="types-strip" id="school-types">
        <div class="container types-list">
            <span><i class="fa-solid fa-circle-check"></i> Nursery</span>
            <span><i class="fa-solid fa-circle-check"></i> Primary</span>
            <span><i class="fa-solid fa-circle-check"></i> Secondary</span>
            <span><i class="fa-solid fa-circle-check"></i> University</span>
            <span><i class="fa-solid fa-circle-check"></i> Vocational</span>
            <span><i class="fa-solid fa-circle-check"></i> Islamic</span>
            <span><i class="fa-solid fa-circle-check"></i> Montessori</span>
            <span><i class="fa-solid fa-circle-check"></i> Special Needs</span>
        </div>
    </div>

    <section class="band" id="features">
        <div class="container">
            <div class="section-head">
                <h2>Everything Your School Needs in One Platform</h2>
                <p>Built for single-campus academies and multi-branch school groups with isolated per-school storage and strict role permissions.</p>
            </div>

            @php
                $features = [
                    ['icon' => 'fa-layer-group', 'title' => 'SaaS & Multi-Branch', 'desc' => 'Branded school portals, isolated storage folders, branch transfers, and consolidated group analytics.'],
                    ['icon' => 'fa-book-open', 'title' => 'Academics & Timetable', 'desc' => 'Classes, sections/arms, clash-free timetables, syllabi, study materials, live classes, and bulk promotion.'],
                    ['icon' => 'fa-user-graduate', 'title' => 'Students & Guardians', 'desc' => 'Online admissions, CSV bulk import, multi-child guardian accounts, extracurriculars, and disciplinary logs.'],
                    ['icon' => 'fa-calendar-check', 'title' => 'Attendance Tracking', 'desc' => 'Daily student, teacher, and staff attendance with QR scanning and automated absent SMS/email alerts.'],
                    ['icon' => 'fa-award', 'title' => 'Exams, CBT & Broadsheets', 'desc' => 'CA1/CA2/Exam scoring, GPA/CGPA, competency & IEP modes, timed CBT quizzes, and A3 landscape broadsheets.'],
                    ['icon' => 'fa-wallet', 'title' => 'Finance & Fee Collection', 'desc' => 'Mass invoicing, discounts/waivers, Paystack, Flutterwave, Stripe & bank transfer verification, and PDF receipts.'],
                    ['icon' => 'fa-users-gear', 'title' => 'HR, Payroll & Leave', 'desc' => 'Employee directory, monthly payroll generation, printable PDF payslips, appraisals, and leave approvals.'],
                    ['icon' => 'fa-book', 'title' => 'Library Management', 'desc' => 'Book catalog, e-book repository, issue/return tracking, automated overdue fines, and printable library cards.'],
                    ['icon' => 'fa-bed', 'title' => 'Hostel Management', 'desc' => 'Gender-matched hostel buildings, room capacities, real-time bed availability, and term allocations.'],
                    ['icon' => 'fa-bus', 'title' => 'Transport & Bus Routes', 'desc' => 'Route fare matrices, pickup stops, vehicle & driver assignment, and automatic transport fee invoicing.'],
                    ['icon' => 'fa-bell-concierge', 'title' => 'Front Office & Reception', 'desc' => 'Visitor check-in/out passes, incoming/outgoing call logs, postal dispatch/receive, and complaint ticketing.'],
                    ['icon' => 'fa-bullhorn', 'title' => 'Communication & CMS', 'desc' => 'Internal messaging, Termii/BulkSMS/Twilio broadcasts with merge tags, events calendar, and public school website.'],
                ];
            @endphp

            <div class="features-grid">
                @foreach($features as $item)
                    <div class="feature-card">
                        <div class="feature-icon"><i class="fa-solid {{ $item['icon'] }}"></i></div>
                        <h3>{{ $item['title'] }}</h3>
                        <p>{{ $item['desc'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="band band-white" id="pricing">
        <div class="container">
            <div class="section-head">
                <h2>Simple, Transparent Pricing</h2>
                <p>Start free for 14 days. Pay monthly, per academic term, or annually via Paystack, Flutterwave, or bank transfer.</p>
            </div>

            <div class="pricing-grid">
                <div class="plan-card">
                    <div>
                        <h3>Trial</h3>
                        <div class="plan-price">Free <span>/ 14 days</span></div>
                        <ul class="plan-list">
                            <li><i class="fa-solid fa-check"></i> Up to 100 students</li>
                            <li><i class="fa-solid fa-check"></i> 1 branch</li>
                            <li><i class="fa-solid fa-check"></i> 500 MB isolated storage</li>
                            <li><i class="fa-solid fa-check"></i> Parent &amp; Student Portal</li>
                        </ul>
                    </div>
                    <a href="/register-school?plan=trial" class="btn btn-outline">Start Free Trial</a>
                </div>

                <div class="plan-card">
                    <div>
                        <h3>Basic</h3>
                        <div class="plan-price">&#8358;15,000 <span>/ month</span></div>
                        <ul class="plan-list">
                            <li><i class="fa-solid fa-check"></i> Up to 300 students</li>
                            <li><i class="fa-solid fa-check"></i> 1 branch</li>
                            <li><i class="fa-solid fa-check"></i> 2 GB isolated storage</li>
                            <li><i class="fa-solid fa-check"></i> Fees, Exams &amp; Attendance</li>
                        </ul>
                    </div>
                    <a href="/register-school?plan=basic" class="btn btn-primary">Choose Basic</a>
                </div>

                <div class="plan-card featured">
                    <div class="plan-tag">Most Popular</div>
                    <div>
                        <h3>Termly</h3>
                        <div class="plan-price">&#8358;40,000 <span>/ term</span></div>
                        <ul class="plan-list">
                            <li><i class="fa-solid fa-check"></i> Up to 800 students</li>
                            <li><i class="fa-solid fa-check"></i> Up to 2 branches</li>
                            <li><i class="fa-solid fa-check"></i> 5 GB isolated storage</li>
                            <li><i class="fa-solid fa-check"></i> CBT, HR, Library &amp; Reports</li>
                        </ul>
                    </div>
                    <a href="/register-school?plan=termly" class="btn btn-gold">Choose Termly</a>
                </div>

                <div class="plan-card">
                    <div>
                        <h3>Enterprise</h3>
                        <div class="plan-price">&#8358;150,000 <span>/ year</span></div>
                        <ul class="plan-list">
                            <li><i class="fa-solid fa-check"></i> Unlimited students</li>
                            <li><i class="fa-solid fa-check"></i> Unlimited branches</li>
                            <li><i class="fa-solid fa-check"></i> 20 GB isolated storage</li>
                            <li><i class="fa-solid fa-check"></i> AI Insights + CBT + Hostel</li>
                        </ul>
                    </div>
                    <a href="/register-school?plan=enterprise" class="btn btn-primary">Choose Enterprise</a>
                </div>
            </div>
        </div>
    </section>

    <section class="band" id="testimonials">
        <div class="container">
            <div class="section-head">
                <h2>Trusted by Modern Schools</h2>
                <p>Built with principals, bursars, and school proprietors across nursery, secondary, Islamic, and tertiary campuses.</p>
            </div>

            <div class="testimonials-grid">
                <div class="quote-card">
                    <p>&ldquo;Generating termly invoices, verifying Paystack receipts, and printing report cards used to take three weeks. With Scholara we finish in a single afternoon.&rdquo;</p>
                    <div class="quote-author">Mrs. Folake Adeyemi</div>
                    <div class="quote-role">Proprietress, Pilot Secondary Academy (Lagos)</div>
                </div>
                <div class="quote-card">
                    <p>&ldquo;Having Quran memorization tracking alongside standard Nigerian termly results in one parent portal has transformed how we engage families.&rdquo;</p>
                    <div class="quote-author">Ustadh Ibrahim Musa</div>
                    <div class="quote-role">Director, Pilot Islamic &amp; Tahfeez School (Abuja)</div>
                </div>
                <div class="quote-card">
                    <p>&ldquo;Managing two campuses with separate bursars while viewing consolidated revenue and attendance on one group report gives us complete visibility.&rdquo;</p>
                    <div class="quote-author">Dr. Chinedu Okafor</div>
                    <div class="quote-role">Chairman, Pilot Multi-Branch Schools Group (Port Harcourt)</div>
                </div>
            </div>
        </div>
    </section>

    <section class="band band-white" id="faq">
        <div class="container">
            <div class="section-head">
                <h2>Frequently Asked Questions</h2>
                <p>Quick answers for proprietors, principals, and ICT coordinators.</p>
            </div>

            <div class="faq-list">
                <details class="faq-item" open>
                    <summary>Do I need to install any software? <i class="fa-solid fa-chevron-down"></i></summary>
                    <p>No installation is required. Scholara runs in any modern browser on phones, tablets, and laptops. Register in 3 steps and your dedicated school portal is live immediately.</p>
                </details>
                <details class="faq-item">
                    <summary>Can I import our existing students and parents? <i class="fa-solid fa-chevron-down"></i></summary>
                    <p>Yes. Download our CSV template, upload your existing student roster, and Scholara automatically validates rows and creates linked student and guardian accounts.</p>
                </details>
                <details class="faq-item">
                    <summary>Does it work in low-connectivity or offline environments? <i class="fa-solid fa-chevron-down"></i></summary>
                    <p>Scholara is engineered for lightweight bandwidth usage, supports offline bank transfer receipt verification, printable PDF broadsheets/cards, and local backup exports.</p>
                </details>
                <details class="faq-item">
                    <summary>How do parents pay school fees? <i class="fa-solid fa-chevron-down"></i></summary>
                    <p>Parents log into your branded portal to pay online via Paystack or Flutterwave (card, bank transfer, USSD) or upload bank transfer proof for bursar verification with instant PDF receipts.</p>
                </details>
                <details class="faq-item">
                    <summary>Can I cancel or export our school data anytime? <i class="fa-solid fa-chevron-down"></i></summary>
                    <p>Yes. There are no lock-in contracts. You can cancel before renewal and export all student, invoice, payment, and attendance records in one click as a CSV ZIP archive.</p>
                </details>
            </div>
        </div>
    </section>

    <footer id="contact">
        <div class="container">
            <div class="footer-inner">
                <a href="/" class="logo" style="color: #ffffff;">
                    <i class="fa-solid fa-graduation-cap"></i>
                    <span>Scholara</span>
                </a>
                <div class="footer-links">
                    <a href="#pricing">Pricing</a>
                    <a href="#features">Features</a>
                    <a href="/scholara-demo">Contact &amp; Demo</a>
                    <a href="/portal/login">Portal Login</a>
                    <a href="/admin/login">Admin Login</a>
                    <a href="/register-school">Register School</a>
                </div>
            </div>
            <div class="footer-copy">
                <span>&copy; {{ date('Y') }} Scholara. All rights reserved.</span>
                <span>One System. Every School.</span>
            </div>
        </div>
    </footer>
</body>
</html>
