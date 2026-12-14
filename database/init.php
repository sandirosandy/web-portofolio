<?php
/**
 * Database Initialization and Seeder Script
 * Run via CLI: php database/init.php
 */

require_once dirname(__DIR__) . '/config/config.php';

function seedDatabase(PDO $pdo): void {
    // 1. Create upload directories if not exist
    $directories = [
        PORTFOLIO_UPLOAD_PATH,
        PROFILE_UPLOAD_PATH,
        CV_UPLOAD_PATH
    ];
    foreach ($directories as $dir) {
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
    }

    // 2. Check and Seed Admin User
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
    if ($stmt->fetch()['count'] == 0) {
        $userStmt = $pdo->prepare("INSERT INTO users (name, username, email, password) VALUES (?, ?, ?, ?)");
        $userStmt->execute([
            'Administrator',
            'admin',
            'admin@portfolio.local',
            password_hash('admin123', PASSWORD_DEFAULT)
        ]);
    }

    // 3. Check and Seed Profile
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM profile");
    if ($stmt->fetch()['count'] == 0) {
        $profileStmt = $pdo->prepare("INSERT INTO profile (name, headline, bio, about, email, phone, location, profile_image, cv_file) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $profileStmt->execute([
            'Sandi Rosandi',
            'Web Developer & UI/UX Designer',
            'Saya memiliki ketertarikan mendalam pada komunikasi digital, web development modern, desain visual, dan arsitektur produk yang elegan serta fungsional.',
            'Halo! Saya seorang praktisi digital yang memadukan keahlian teknis pengembangan website dengan kepekaan desain antarmuka. Dengan pengalaman dalam membangun aplikasi berbasis PHP, SQLite, JavaScript, dan desain antarmuka di Figma, saya fokus menciptakan pengalaman digital yang cepat, responsif, berkinerja tinggi, dan berpusat pada pengguna.',
            'contact@sandirosandi.dev',
            '+62 812 3456 7890',
            'Bandung, Indonesia',
            'avatar-default.svg',
            'sample-cv.pdf'
        ]);

        // Create sample placeholder avatar if not exists
        $avatarPath = PROFILE_UPLOAD_PATH . 'avatar-default.svg';
        if (!file_exists($avatarPath)) {
            $avatarSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 400" width="100%" height="100%">
  <defs>
    <linearGradient id="avatarGrad" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="#0F172A"/>
      <stop offset="100%" stop-color="#334155"/>
    </linearGradient>
    <linearGradient id="accentGrad" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="#2563EB"/>
      <stop offset="100%" stop-color="#38BDF8"/>
    </linearGradient>
  </defs>
  <rect width="400" height="400" fill="url(#avatarGrad)"/>
  <circle cx="200" cy="140" r="65" fill="url(#accentGrad)"/>
  <path d="M100 320 C100 240, 300 240, 300 320 Z" fill="url(#accentGrad)"/>
  <circle cx="200" cy="135" r="55" fill="#FFFFFF" opacity="0.9"/>
  <path d="M115 320 C115 255, 285 255, 285 320 Z" fill="#FFFFFF" opacity="0.9"/>
  <text x="200" y="370" font-family="system-ui, -apple-system, sans-serif" font-size="20" font-weight="600" fill="#94A3B8" text-anchor="middle">SR</text>
</svg>';
            file_put_contents($avatarPath, $avatarSvg);
        }

        // Create sample dummy CV file
        $cvPath = CV_UPLOAD_PATH . 'sample-cv.pdf';
        if (!file_exists($cvPath)) {
            file_put_contents($cvPath, "%PDF-1.4\n% Sample Curriculum Vitae\n1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R >>\nendobj\n4 0 obj\n<< /Length 55 >>\nstream\nBT /F1 24 Tf 100 700 Td (Curriculum Vitae - Sandi Rosandi) Tj ET\nendstream\nendobj\nxref\n0 5\n0000000000 65535 f \n0000000010 00000 n \n0000000060 00000 n \n0000000117 00000 n \n0000000201 00000 n \ntrailer\n<< /Size 5 /Root 1 0 R >>\nstartxref\n306\n%%EOF");
        }
    }

    // 4. Check and Seed Categories
    $categories = [
        ['name' => 'Design', 'slug' => 'design'],
        ['name' => 'Coding / App', 'slug' => 'coding-app'],
        ['name' => 'Website', 'slug' => 'website'],
        ['name' => 'UI/UX', 'slug' => 'ui-ux'],
        ['name' => 'Certificate', 'slug' => 'certificate'],
        ['name' => 'Other', 'slug' => 'other']
    ];

    $catStmt = $pdo->prepare("INSERT OR IGNORE INTO categories (name, slug) VALUES (?, ?)");
    foreach ($categories as $cat) {
        $catStmt->execute([$cat['name'], $cat['slug']]);
    }

    // 5. Check and Seed Portfolio Items
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM portfolio");
    if ($stmt->fetch()['count'] == 0) {
        // Fetch category map
        $catMap = [];
        $res = $pdo->query("SELECT id, slug FROM categories")->fetchAll();
        foreach ($res as $r) {
            $catMap[$r['slug']] = $r['id'];
        }

        // Generate sample project thumbnails
        $sampleProjects = [
            [
                'title' => 'NutriCore Health & Meal Planner',
                'slug' => 'nutricore',
                'category_slug' => 'coding-app',
                'short_description' => 'Aplikasi web pemantau nutrisi harian berbasis kalkulasi kalori cerdas dan rekomendasi menu seimbang.',
                'description' => 'NutriCore adalah platform manajemen kesehatan personal yang membantu pengguna memantau konsumsi makronutrisi harian, mengatur jadwal makan, serta menghitung target kalori secara presisi. Dibangun dengan fokus pada kecepatan performa dan kemudahan penggunaan di perangkat mobile.',
                'problem' => 'Banyak pengguna kesulitan mencatat konsumsi harian karena aplikasi yang ada terlalu rumit, lambat saat loading, dan membutuhkan koneksi internet konstan.',
                'solution' => 'Merancang antarmuka minimalis dengan fitur quick-log 1-klik, sistem pencarian bahan makanan instan, serta integrasi visual ringkas dashboard makro.',
                'features' => "• Quick logging asupan kalori & air minum\n• Grafik tren mingguan makronutrisi (Protein, Karbohidrat, Lemak)\n• Rekomendasi resep sehat berdasarkan target kalori\n• Export laporan nutrisi format PDF",
                'technologies' => 'PHP Native, SQLite, JavaScript ES6, Chart.js, HTML5 Canvas, CSS Grid',
                'result' => 'Berhasil meningkatkan efisiensi waktu pencatatan makanan pengguna hingga 40% dan mendapatkan respon positif dalam pengujian beta.',
                'thumbnail' => 'thumb-nutricore.svg',
                'year' => '2025',
                'role' => 'Full-Stack Developer & UI Designer',
                'demo_url' => 'https://example.com/nutricore',
                'github_url' => 'https://github.com/example/nutricore',
                'is_featured' => 1,
                'sort_order' => 1
            ],
            [
                'title' => 'Personal Portfolio Architecture',
                'slug' => 'personal-portfolio',
                'category_slug' => 'website',
                'short_description' => 'Website portfolio profesional dengan performa ultra cepat menggunakan PHP Native dan SQLite tanpa dependency berat.',
                'description' => 'Website portfolio arsitektur modular yang dirancang untuk kecepatan loading optimal, keamanan data maksimal dengan CSRF protection, serta panel admin lengkap untuk mengelola konten portfolio dan pesan masuk.',
                'problem' => 'Kebutuhan akan showcase portfolio yang mandiri, tidak bergantung pada database server eksternal seperti MySQL yang berat, serta mudah di-deploy di hosting apa pun.',
                'solution' => 'Mengembangkan sistem berbasis SQLite PDO dengan struktur modular, sanitasi data ketat, dan desain minimalis modern yang mengutamakan tipografi.',
                'features' => "• Dynamic Category Filtering & Interactive Lightbox\n• Admin Dashboard dengan CRUD lengkap\n• Proteksi keamanan CSRF & XSS prevention\n• SEO Meta Tagging & Clean Slug URLs",
                'technologies' => 'PHP 8+, SQLite 3, Vanilla JavaScript, Modern CSS3, Font Awesome',
                'result' => 'Skor Google PageSpeed 99/100 dengan waktu muat di bawah 300ms dan struktur kode yang mudah dikembangkan.',
                'thumbnail' => 'thumb-portfolio.svg',
                'year' => '2026',
                'role' => 'Lead Developer & Architect',
                'demo_url' => 'https://example.com/portfolio',
                'github_url' => 'https://github.com/example/portfolio',
                'is_featured' => 1,
                'sort_order' => 2
            ],
            [
                'title' => 'SaaS Analytics UI/UX System',
                'slug' => 'saas-analytics-ui',
                'category_slug' => 'ui-ux',
                'short_description' => 'Eksplorasi antarmuka dashboard analitik B2B dengan visual hierarchy tinggi dan dark-mode adaptif.',
                'description' => 'Proyek perancangan UI/UX komprehensif untuk platform analitik SaaS. Menekankan kemudahan pembacaan metrik finansial, pergerakan trafik pengunjung secara real-time, dan modular widget system.',
                'problem' => 'Platform analitik tradisional sering mengalami cognitive overload akibat terlalu banyak data disajikan dalam satu layar tanpa hierarki yang jelas.',
                'solution' => 'Menerapkan card-based layout dengan visual chunking, micro-charts interaktif, dan palet warna kontras tinggi yang ramah mata.',
                'features' => "• 24+ Layout Layar Desktop & Mobile\n• Design System lengkap dengan 50+ komponen reusable\n• Interactive High-Fidelity Prototype di Figma",
                'technologies' => 'Figma, FigJam, UI/UX Research, Design Tokens, Prototyping',
                'result' => 'Tingkat usability score 92/100 pada pengujian Maze dengan 20 partisipan UX tester.',
                'thumbnail' => 'thumb-saas.svg',
                'year' => '2025',
                'role' => 'UI/UX Researcher & Product Designer',
                'demo_url' => 'https://figma.com/@example/saas-analytics',
                'github_url' => '',
                'is_featured' => 1,
                'sort_order' => 3
            ],
            [
                'title' => 'Brand Identity & Visual Kit',
                'slug' => 'brand-identity-kit',
                'category_slug' => 'design',
                'short_description' => 'Konsep identitas visual modern, tipografi, panduan warna, dan aset media sosial untuk startup teknologi.',
                'description' => 'Perancangan identitas merek menyeluruh mulai dari logo mark, logotype, typography hierarchy, aturan layout stationery, hingga template posting Instagram dan banner LinkedIn.',
                'problem' => 'Merek startup membutuhkan identitas visual yang solid, futuristik, namun tetap approachable bagi pasar enterprise.',
                'solution' => 'Mengembangkan logo berbasis grid geometris dengan perpaduan warna navy gelap dan cyan elektrik yang mencerminkan stabilitas serta inovasi.',
                'features' => "• Brand Guidelines Book (PDF 32 Halaman)\n• Vector Logo Pack (SVG, AI, EPS, PNG)\n• 15 Template Social Media Post & Story",
                'technologies' => 'Adobe Illustrator, Adobe Photoshop, Figma, Typography System',
                'result' => 'Merek berhasil diluncurkan dengan konsistensi visual di seluruh channel media sosial dan website.',
                'thumbnail' => 'thumb-brand.svg',
                'year' => '2024',
                'role' => 'Graphic & Brand Designer',
                'demo_url' => '',
                'github_url' => '',
                'is_featured' => 0,
                'sort_order' => 4
            ],
            [
                'title' => 'Web Security & Database Specialist',
                'slug' => 'cert-web-security',
                'category_slug' => 'certificate',
                'short_description' => 'Sertifikasi kompetensi profesional dalam keamanan aplikasi web, penanganan SQL injection, dan arsitektur database.',
                'description' => 'Sertifikasi kompetensi tingkat lanjut yang mencakup pemahaman mendalam tentang OWASP Top 10 vulnerabilities, mitigasi CSRF/XSS, manajemen session aman, serta optimasi query SQLite dan relasional.',
                'problem' => '',
                'solution' => '',
                'features' => "• Validasi input & Prepared statements\n• Implementasi HTTP Security Headers & Sanitization\n• Session hardening & password cryptography",
                'technologies' => 'OWASP Guidelines, SQLite Security, PHP Cryptography, HTTPS/TLS',
                'result' => 'Lulus ujian sertifikasi dengan predikat Distinction (Skor 96%).',
                'thumbnail' => 'thumb-cert.svg',
                'year' => '2025',
                'role' => 'Certified Professional',
                'demo_url' => 'https://credential.net/example-cert',
                'github_url' => '',
                'is_featured' => 0,
                'sort_order' => 5
            ]
        ];

        $portStmt = $pdo->prepare("INSERT INTO portfolio (
            category_id, title, slug, short_description, description, problem, solution,
            features, technologies, result, thumbnail, year, role, demo_url, github_url, is_featured, sort_order
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

        $imgStmt = $pdo->prepare("INSERT INTO portfolio_images (portfolio_id, image, sort_order) VALUES (?, ?, ?)");

        // Thumb colors palette
        $thumbDefs = [
            'thumb-nutricore.svg' => ['NutriCore', '#0F172A', '#10B981', 'Health & Meal App'],
            'thumb-portfolio.svg' => ['Portfolio', '#0F172A', '#2563EB', 'PHP Native + SQLite'],
            'thumb-saas.svg' => ['Analytics', '#0F172A', '#6366F1', 'UI/UX Dashboard'],
            'thumb-brand.svg' => ['Branding', '#0F172A', '#F59E0B', 'Visual Identity Kit'],
            'thumb-cert.svg' => ['Certificate', '#0F172A', '#0EA5E9', 'Web Security Specialist']
        ];

        foreach ($thumbDefs as $fileName => $meta) {
            $svgPath = PORTFOLIO_UPLOAD_PATH . $fileName;
            if (!file_exists($svgPath)) {
                $svgContent = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 500" width="100%" height="100%">
  <defs>
    <linearGradient id="bgGrad_' . md5($fileName) . '" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="' . $meta[1] . '"/>
      <stop offset="100%" stop-color="#1E293B"/>
    </linearGradient>
    <pattern id="gridPattern_' . md5($fileName) . '" width="30" height="30" patternUnits="userSpaceOnUse">
      <path d="M 30 0 L 0 0 0 30" fill="none" stroke="#334155" stroke-width="0.5" stroke-opacity="0.4"/>
    </pattern>
  </defs>
  <rect width="800" height="500" fill="url(#bgGrad_' . md5($fileName) . ')"/>
  <rect width="800" height="500" fill="url(#gridPattern_' . md5($fileName) . ')"/>
  <circle cx="400" cy="210" r="70" fill="' . $meta[2] . '" fill-opacity="0.15"/>
  <circle cx="400" cy="210" r="50" fill="' . $meta[2] . '" fill-opacity="0.25"/>
  <text x="400" y="220" font-family="system-ui, -apple-system, sans-serif" font-size="34" font-weight="700" fill="#F8FAFC" text-anchor="middle">' . htmlspecialchars($meta[0]) . '</text>
  <rect x="250" y="270" width="300" height="32" rx="16" fill="#334155" fill-opacity="0.8"/>
  <text x="400" y="291" font-family="system-ui, -apple-system, sans-serif" font-size="14" font-weight="500" fill="#94A3B8" text-anchor="middle">' . htmlspecialchars($meta[3]) . '</text>
</svg>';
                file_put_contents($svgPath, $svgContent);
            }
        }

        foreach ($sampleProjects as $proj) {
            $catId = $catMap[$proj['category_slug']] ?? 1;
            $portStmt->execute([
                $catId,
                $proj['title'],
                $proj['slug'],
                $proj['short_description'],
                $proj['description'],
                $proj['problem'],
                $proj['solution'],
                $proj['features'],
                $proj['technologies'],
                $proj['result'],
                $proj['thumbnail'],
                $proj['year'],
                $proj['role'],
                $proj['demo_url'],
                $proj['github_url'],
                $proj['is_featured'],
                $proj['sort_order']
            ]);

            $portfolioId = $pdo->lastInsertId();

            // Insert gallery images
            $imgStmt->execute([$portfolioId, $proj['thumbnail'], 1]);
        }
    }

    // 6. Check and Seed Skills
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM skills");
    if ($stmt->fetch()['count'] == 0) {
        $skills = [
            ['name' => 'PHP 8+', 'category' => 'Backend & Logic', 'level' => 'Advanced', 'sort_order' => 1],
            ['name' => 'SQLite / PDO', 'category' => 'Backend & Logic', 'level' => 'Advanced', 'sort_order' => 2],
            ['name' => 'JavaScript (ES6+)', 'category' => 'Frontend', 'level' => 'Advanced', 'sort_order' => 3],
            ['name' => 'HTML5 / Semantic Web', 'category' => 'Frontend', 'level' => 'Expert', 'sort_order' => 4],
            ['name' => 'CSS3 / Grid & Flexbox', 'category' => 'Frontend', 'level' => 'Expert', 'sort_order' => 5],
            ['name' => 'Figma & UI Prototyping', 'category' => 'UI/UX & Design', 'level' => 'Advanced', 'sort_order' => 6],
            ['name' => 'Canva & Visual Assets', 'category' => 'UI/UX & Design', 'level' => 'Advanced', 'sort_order' => 7],
            ['name' => 'Git & Version Control', 'category' => 'Tools & Workflow', 'level' => 'Intermediate', 'sort_order' => 8],
            ['name' => 'REST APIs & JSON', 'category' => 'Backend & Logic', 'level' => 'Intermediate', 'sort_order' => 9],
            ['name' => 'Responsive Web Design', 'category' => 'Frontend', 'level' => 'Expert', 'sort_order' => 10],
            ['name' => 'Web Security & CSRF', 'category' => 'Tools & Workflow', 'level' => 'Intermediate', 'sort_order' => 11],
            ['name' => 'Adobe Photoshop', 'category' => 'UI/UX & Design', 'level' => 'Intermediate', 'sort_order' => 12]
        ];

        $skillStmt = $pdo->prepare("INSERT INTO skills (name, category, level, sort_order) VALUES (?, ?, ?, ?)");
        foreach ($skills as $s) {
            $skillStmt->execute([$s['name'], $s['category'], $s['level'], $s['sort_order']]);
        }
    }

    // 7. Check and Seed Experiences & Education
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM experiences");
    if ($stmt->fetch()['count'] == 0) {
        $experiences = [
            [
                'title' => 'Web Developer & Digital Specialist',
                'organization' => 'Freelance & Studio Projects',
                'description' => 'Mengembangkan aplikasi web berbasis PHP Native, REST API, dan antarmuka responsif untuk berbagai klien UMKM dan industri kreatif.',
                'start_date' => '2024',
                'end_date' => 'Present',
                'type' => 'experience',
                'sort_order' => 1
            ],
            [
                'title' => 'UI/UX & Front-End Intern',
                'organization' => 'Digital Media Agency',
                'description' => 'Mendesain wireframe, high-fidelity mockups di Figma, dan mengimplementasikannya menjadi template HTML/CSS yang cepat dan ramah SEO.',
                'start_date' => '2023',
                'end_date' => '2024',
                'type' => 'experience',
                'sort_order' => 2
            ],
            [
                'title' => 'S1 Ilmu Komunikasi / Teknik Informatika',
                'organization' => 'Universitas Negeri',
                'description' => 'Fokus kajian pada komunikasi digital, human-computer interaction (HCI), rekayasa perangkat lunak, dan media interaktif.',
                'start_date' => '2021',
                'end_date' => '2025',
                'type' => 'education',
                'sort_order' => 3
            ],
            [
                'title' => 'Koordinator Divisi IT & Publikasi',
                'organization' => 'Himpunan Mahasiswa',
                'description' => 'Memimpin tim pengembang website portal organisasi dan mengelola strategi visual konten publikasi digital.',
                'start_date' => '2022',
                'end_date' => '2023',
                'type' => 'organization',
                'sort_order' => 4
            ]
        ];

        $expStmt = $pdo->prepare("INSERT INTO experiences (title, organization, description, start_date, end_date, type, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)");
        foreach ($experiences as $e) {
            $expStmt->execute([$e['title'], $e['organization'], $e['description'], $e['start_date'], $e['end_date'], $e['type'], $e['sort_order']]);
        }
    }

    // 8. Check and Seed Social Links
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM social_links");
    if ($stmt->fetch()['count'] == 0) {
        $socials = [
            ['platform' => 'GitHub', 'username' => 'sandirosandi', 'url' => 'https://github.com', 'icon' => 'fab fa-github', 'sort_order' => 1],
            ['platform' => 'LinkedIn', 'username' => 'sandirosandi', 'url' => 'https://linkedin.com', 'icon' => 'fab fa-linkedin-in', 'sort_order' => 2],
            ['platform' => 'Instagram', 'username' => '@sandirosandi', 'url' => 'https://instagram.com', 'icon' => 'fab fa-instagram', 'sort_order' => 3],
            ['platform' => 'Twitter / X', 'username' => '@sandirosandi', 'url' => 'https://twitter.com', 'icon' => 'fab fa-x-twitter', 'sort_order' => 4],
            ['platform' => 'Dribbble', 'username' => 'sandirosandi', 'url' => 'https://dribbble.com', 'icon' => 'fab fa-dribbble', 'sort_order' => 5]
        ];

        $socStmt = $pdo->prepare("INSERT INTO social_links (platform, username, url, icon, sort_order) VALUES (?, ?, ?, ?, ?)");
        foreach ($socials as $soc) {
            $socStmt->execute([$soc['platform'], $soc['username'], $soc['url'], $soc['icon'], $soc['sort_order']]);
        }
    }

    // 9. Check and Seed Sample Messages
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM contact_messages");
    if ($stmt->fetch()['count'] == 0) {
        $messages = [
            [
                'name' => 'Maya Pratama',
                'email' => 'maya@example.com',
                'subject' => 'Kolaborasi Project UI/UX App',
                'message' => 'Halo Sandi, saya melihat portfolio Anda dan sangat tertarik dengan studi kasus NutriCore. Apakah Anda terbuka untuk project freelance pengembangan UI aplikasi mobile?',
                'is_read' => 0
            ],
            [
                'name' => 'Budi Santoso',
                'email' => 'budi@techcorp.id',
                'subject' => 'Tawaran Kerjasama Web Development',
                'message' => 'Selamat siang, kami tertarik dengan portofolio web Anda dan ingin mendiskusikan peluang kerjasama pembuatan company profile modern.',
                'is_read' => 1
            ]
        ];

        $msgStmt = $pdo->prepare("INSERT INTO contact_messages (name, email, subject, message, is_read) VALUES (?, ?, ?, ?, ?)");
        foreach ($messages as $m) {
            $msgStmt->execute([$m['name'], $m['email'], $m['subject'], $m['message'], $m['is_read']]);
        }
    }

    // 10. Check and Seed Settings
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM settings");
    if ($stmt->fetch()['count'] == 0) {
        $settings = [
            ['setting_key' => 'site_title', 'setting_value' => 'Sandi Rosandi — Personal Portfolio'],
            ['setting_key' => 'meta_description', 'setting_value' => 'Personal portfolio of Sandi Rosandi - Web Developer, UI/UX Designer, and Communication Specialist.'],
            ['setting_key' => 'footer_tagline', 'setting_value' => 'Crafting clean, accessible, and high-performance digital experiences.'],
            ['setting_key' => 'hero_badge', 'setting_value' => 'Available for freelance & collaborations'],
            ['setting_key' => 'contact_email_direct', 'setting_value' => 'contact@sandirosandi.dev']
        ];

        $setStmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)");
        foreach ($settings as $st) {
            $setStmt->execute([$st['setting_key'], $st['setting_value']]);
        }
    }
}

// If invoked from command line directly
if (php_sapi_name() === 'cli' && basename(__FILE__) === basename($_SERVER['SCRIPT_NAME'] ?? '')) {
    echo "Initializing database...\n";
    $pdo = Database::getConnection();
    seedDatabase($pdo);
    echo "Database initialized and seeded successfully at: " . DB_FILE . "\n";
    echo "Admin credentials:\n";
    echo "Username: admin\n";
    echo "Password: admin123\n";
}
