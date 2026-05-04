<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OpenLibrary | A Space for Every Learner</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --primary: #4f46e5;
            --primary-hover: #4338ca;
            --dark: #0f172a;
            --text-gray: #64748b;
            --bg-light: #f8fafc;
        }

        * { box-sizing: border-box; transition: all 0.3s ease; }
        body { margin: 0; font-family: 'Inter', sans-serif; background-color: #fff; color: var(--dark); overflow-x: hidden; }

        /* --- Navigation --- */
        nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 8%;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 2px 15px rgba(0,0,0,0.05);
        }
        .logo {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            color: var(--primary);
            text-decoration: none;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* --- Hero Section --- */
        .hero {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 60px 8% 100px 8%;
            background: linear-gradient(135deg, #f8fafc 0%, #eff6ff 100%);
            min-height: 85vh;
            gap: 50px;
        }
        .hero-content { flex: 1.2; }
        .hero-content h1 { 
            font-family: 'Playfair Display', serif; 
            font-size: 3.8rem; 
            margin-bottom: 25px; 
            line-height: 1.1; 
            color: var(--dark);
        }
        .hero-content p { font-size: 1.25rem; color: var(--text-gray); margin-bottom: 40px; max-width: 500px; }

        .btn-group { display: flex; gap: 20px; }
        .btn {
            padding: 16px 35px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            display: inline-block;
        }
        .btn-primary { background: var(--primary); color: #fff; box-shadow: 0 10px 20px -5px rgba(79, 70, 229, 0.4); }
        .btn-primary:hover { transform: translateY(-3px); background: var(--primary-hover); }
        .btn-outline { border: 2px solid var(--primary); color: var(--primary); }
        .btn-outline:hover { background: var(--primary); color: #fff; }

        .hero-image { flex: 1; position: relative; }
        .main-img-wrapper {
            width: 100%;
            height: 500px;
            border-radius: 40px;
            overflow: hidden;
            box-shadow: 0 30px 60px -12px rgba(0, 0, 0, 0.2);
        }
        .main-img-wrapper img { width: 100%; height: 100%; object-fit: cover; }

        /* --- About Section (For Every Individual) --- */
        .about-section { padding: 100px 8%; text-align: center; background: #fff; }
        .about-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); 
            gap: 40px; 
            margin-top: 60px;
        }
        .about-card {
            padding: 40px;
            border-radius: 20px;
            background: var(--bg-light);
            text-align: left;
        }
        .about-card i { font-size: 2.5rem; color: var(--primary); margin-bottom: 20px; }
        .about-card h3 { font-size: 1.5rem; margin-bottom: 15px; font-family: 'Playfair Display', serif; }

        /* --- Gallery Section --- */
        .gallery { padding: 80px 8%; background: #f1f5f9; }
        .gallery-h2 { text-align: center; font-family: 'Playfair Display', serif; font-size: 2.5rem; margin-bottom: 50px; }
        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            height: 400px;
        }
        .gallery-item { border-radius: 20px; overflow: hidden; position: relative; }
        .gallery-item img { width: 100%; height: 100%; object-fit: cover; }
        .gallery-item:nth-child(1) { grid-row: span 2; }

        /* --- Footer --- */
        footer { padding: 60px 8%; background: var(--dark); color: #94a3b8; text-align: center; }
        
        /* Mobile Responsive */
        @media (max-width: 968px) {
            .hero { flex-direction: column; text-align: center; padding-top: 40px; }
            .hero-content h1 { font-size: 2.8rem; }
            .hero-content p { margin: 0 auto 30px; }
            .btn-group { justify-content: center; }
            .gallery-grid { grid-template-columns: 1fr; height: auto; }
            .main-img-wrapper { height: 350px; }
        }
    </style>
</head>
<body>

    <nav>
        <a href="index.php" class="logo"><i class="fas fa-book-reader"></i> OpenLibrary</a>
        <div class="nav-links">
            <a href="login.php" style="text-decoration: none; color: var(--dark); font-weight: 600; margin-right: 25px;">Sign In</a>
            <a href="register.php" class="btn btn-primary" style="padding: 12px 25px; border-radius: 10px;">Join the Library</a>
        </div>
    </nav>

    <section class="hero">
        <div class="hero-content">
            <h1>Ignite Your <br>Curiosity.</h1>
            <p>A digital gateway built for every individual. Whether you study for school, for work, or for the joy of learning, our doors are open.</p>
            <div class="btn-group">
                <a href="register.php" class="btn btn-primary">Start Studying Now</a>
                <a href="catalog.php" class="btn btn-outline">Browse Catalog</a>
            </div>
        </div>
        <div class="hero-image">
            <div class="main-img-wrapper">
                <img src="https://images.unsplash.com/photo-1524995997946-a1c2e315a42f?ixlib=rb-4.0.3&auto=format&fit=crop&w=1000&q=80" alt="Beautiful Library">
            </div>
        </div>
    </section>

    <section class="about-section">
        <h2 style="font-family: 'Playfair Display', serif; font-size: 2.8rem;">Knowledge for Everyone</h2>
        <p style="color: var(--text-gray); max-width: 700px; margin: 0 auto;">We believe that the right to study belongs to everyone. Our mission is to provide a seamless digital experience for all lifelong learners.</p>
        
        <div class="about-grid">
            <div class="about-card">
                <i class="fas fa-users"></i>
                <h3>Community Driven</h3>
                <p>Designed for individuals of all backgrounds—from students to professionals and retirees.</p>
            </div>
            <div class="about-card">
                <i class="fas fa-feather-alt"></i>
                <h3>Curated Content</h3>
                <p>A diverse selection of books across various categories including Science, Arts, and History.</p>
            </div>
            <div class="about-card">
                <i class="fas fa-mobile-alt"></i>
                <h3>Modern Access</h3>
                <p>Access your personal dashboard and request reading codes instantly from any device.</p>
            </div>
        </div>
    </section>

    <section class="gallery">
        <h2 class="gallery-h2">Explore Our Collection</h2>
        <div class="gallery-grid">
            <div class="gallery-item">
                <img src="https://images.unsplash.com/photo-1507842217343-583bb7270b66?auto=format&fit=crop&w=800&q=80" alt="Library Study">
            </div>
            <div class="gallery-item">
                <img src="https://images.unsplash.com/photo-1481627834876-b7833e8f5570?auto=format&fit=crop&w=800&q=80" alt="Books">
            </div>
            <div class="gallery-item">
                <img src="https://images.unsplash.com/photo-1532012197267-da84d127e765?auto=format&fit=crop&w=800&q=80" alt="Learning">
            </div>
        </div>
    </section>

    <footer>
        <div class="logo" style="color: #fff; justify-content: center; margin-bottom: 20px;">
            <i class="fas fa-book-reader"></i> OpenLibrary
        </div>
        <p>Built with for every individual who wishes to study.</p>
        <p style="font-size: 0.8rem; margin-top: 20px;">&copy; 2026 Digital Library System. All Rights Reserved.</p>
    </footer>

</body>
</html>