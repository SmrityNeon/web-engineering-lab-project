<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meal Management System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .hero {
            background: linear-gradient(135deg, #2c3e50, #3498db);
            color: white;
            padding: 80px 0;
            text-align: center;
        }
        
        .hero h1 {
            font-size: 3rem;
            margin-bottom: 20px;
        }
        
        .hero p {
            font-size: 1.2rem;
            max-width: 800px;
            margin: 0 auto 30px;
        }
        
        .features {
            padding: 60px 0;
            background-color: #f8f9fa;
        }
        
        .feature-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-top: 40px;
        }
        
        .feature-card {
            background: white;
            border-radius: 8px;
            padding: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            text-align: center;
            transition: transform 0.3s ease;
        }
        
        .feature-card:hover {
            transform: translateY(-5px);
        }
        
        .feature-icon {
            font-size: 3rem;
            margin-bottom: 20px;
            color: #3498db;
        }
        
        .cta-section {
            padding: 80px 0;
            text-align: center;
            background-color: #2c3e50;
            color: white;
        }
        
        .btn-large {
            padding: 15px 30px;
            font-size: 1.2rem;
            margin: 0 10px;
        }
        
        .stats {
            display: flex;
            justify-content: center;
            gap: 50px;
            margin-top: 40px;
            flex-wrap: wrap;
        }
        
        .stat-item {
            text-align: center;
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: #3498db;
            margin-bottom: 10px;
        }
        
        .testimonials {
            padding: 80px 0;
            background-color: #f8f9fa;
        }
        
        .testimonial-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-top: 40px;
        }
        
        .testimonial-card {
            background: white;
            border-radius: 8px;
            padding: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .testimonial-text {
            font-style: italic;
            margin-bottom: 20px;
        }
        
        .testimonial-author {
            font-weight: bold;
            color: #2c3e50;
        }
        
        footer {
            background-color: #2c3e50;
            color: white;
            padding: 40px 0;
            text-align: center;
        }
    </style>
</head>
<body>
    <header>
        <div class="container">
            <h1>Meal Management System</h1>
            <nav>
                <ul>
                    <li><a href="#features">Features</a></li>
                    <li><a href="#testimonials">Testimonials</a></li>
                    <li><a href="student/login.php">Student Login</a></li>
                    <li><a href="admin/login.php">Admin Login</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <section class="hero">
        <div class="container">
            <h1>Welcome to the Meal Management System</h1>
            <p>Efficiently manage student meals, payments, and feedback with our comprehensive solution designed for educational institutions.</p>
            <a href="student/register.php" class="btn btn-primary btn-large">Get Started</a>
            <a href="#features" class="btn btn-secondary btn-large">Learn More</a>
        </div>
    </section>

    <section id="features" class="features">
        <div class="container">
            <h2>Key Features</h2>
            <div class="feature-cards">
                <div class="feature-card">
                    <div class="feature-icon">🍽️</div>
                    <h3>Meal Booking</h3>
                    <p>Students can easily book meals for breakfast, lunch, and dinner with our intuitive calendar interface.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">💳</div>
                    <h3>Payment System</h3>
                    <p>Integrated payment tracking with transaction ID verification and approval workflow.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">📊</div>
                    <h3>Dashboard Analytics</h3>
                    <p>Comprehensive dashboards for both students and administrators with real-time data.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">📝</div>
                    <h3>Feedback Management</h3>
                    <p>Students can submit feedback and track the status of their complaints or suggestions.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">🔔</div>
                    <h3>Notifications</h3>
                    <p>Automatic alerts for payment deadlines, meal booking reminders, and important announcements.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">📱</div>
                    <h3>Responsive Design</h3>
                    <p>Access the system from any device - desktop, tablet, or smartphone.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="stats">
        <div class="stat-item">
            <div class="stat-number">500+</div>
            <div class="stat-label">Students Served</div>
        </div>
        <div class="stat-item">
            <div class="stat-number">1500+</div>
            <div class="stat-label">Meals Booked Daily</div>
        </div>
        <div class="stat-item">
            <div class="stat-number">99%</div>
            <div class="stat-label">Satisfaction Rate</div>
        </div>
    </section>

    <section id="testimonials" class="testimonials">
        <div class="container">
            <h2>What Our Users Say</h2>
            <div class="testimonial-cards">
                <div class="testimonial-card">
                    <div class="testimonial-text">
                        "The meal management system has made it so easy to book my meals and track my payments. I love the intuitive interface!"
                    </div>
                    <div class="testimonial-author">- Sarah Johnson, Student</div>
                </div>
                
                <div class="testimonial-card">
                    <div class="testimonial-text">
                        "As a hall manager, this system has saved me countless hours. The reporting features are excellent and the payment approval process is seamless."
                    </div>
                    <div class="testimonial-author">- Robert Smith, Hall Manager</div>
                </div>
                
                <div class="testimonial-card">
                    <div class="testimonial-text">
                        "The notification system ensures I never miss a payment deadline. The mobile-friendly design means I can manage everything from my phone."
                    </div>
                    <div class="testimonial-author">- Michael Chen, Student</div>
                </div>
            </div>
        </div>
    </section>

    <section class="cta-section">
        <div class="container">
            <h2>Ready to Get Started?</h2>
            <p>Join hundreds of students and administrators who are already benefiting from our Meal Management System</p>
            <a href="student/register.php" class="btn btn-primary btn-large">Register Now</a>
            <a href="student/login.php" class="btn btn-secondary btn-large">Student Login</a>
            <a href="admin/login.php" class="btn btn-secondary btn-large">Admin Login</a>
        </div>
    </section>

    <footer>
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> Meal Management System. All rights reserved.</p>
            <p>Contact: support@mealmanagement.com | Phone: (123) 456-7890</p>
        </div>
    </footer>
</body>
</html>
