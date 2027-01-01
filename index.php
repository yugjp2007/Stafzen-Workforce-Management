
<?php

require_once 'includes/functions.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

?>

<!doctype html>
<html lang="en">

<head>

    <meta charset="utf-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >

    <title>STAFZEN | Workforce Management</title>

    <link
        rel="stylesheet"
        href="css/style.css"
    >

</head>


<body class="landing">


    <!-- Navigation Bar -->
    <header class="navbar">

        <a class="brand" href="index.php">

            <span class="brand-mark">S</span>

            <span>STAFZEN</span>

        </a>


        <div class="nav-status">

            <span class="status-dot"></span>

            Workforce platform

        </div>

    </header>


    <!-- Main Hero Section -->
    <main class="hero">


        <!-- Hero Content -->
        <div class="hero-content">

            <div class="tagline">
                WORKFORCE MANAGEMENT SYSTEM
            </div>


            <h1>
                Manage your workforce.
                <span>Smarter.</span>
            </h1>


            <p class="description">

                A centralized workspace to manage employees,
                track attendance, organize leave requests and
                simplify everyday workforce operations.

            </p>


            <!-- Hero Buttons -->
            <div class="hero-buttons">

                <a
                    href="login.php?role=employee"
                    class="btn-primary"
                >
                    Employee sign in →
                </a>


                <a
                    href="login.php?role=admin"
                    class="btn-secondary"
                >
                    Administrator sign in
                </a>


                <a
                    href="#features"
                    class="btn-secondary"
                >
                    Explore features
                </a>

            </div>


            <div class="signup-shortcuts">

                New to STAFZEN?

                <a href="register.php?role=employee">
                    Create employee account
                </a>

                ·

                <a href="register.php?role=admin">
                    Create administrator account
                </a>

            </div>


            <!-- System Information -->
            <div class="system-info">


                <div>

                    <span class="info-label">
                        APPLICATION
                    </span>

                    <strong>STAFZEN</strong>

                </div>


                <div>

                    <span class="info-label">
                        BACKEND
                    </span>

                    <strong>PHP + MySQL</strong>

                </div>


                <div>

                    <span class="info-label">
                        VERSION
                    </span>

                    <strong>1.0.0</strong>

                </div>

            </div>

        </div>


        <section
            class="features"
            id="features"
        >


            <!-- Feature 1 -->
            <article class="feature-card">

                <span class="feature-number">
                    01
                </span>

                <h3>
                    Employee directory
                </h3>

                <p>

                    Keep employee details, roles, departments
                    and employment status organized.

                </p>

            </article>


            <!-- Feature 2 -->
            <article class="feature-card">

                <span class="feature-number">
                    02
                </span>

                <h3>
                    Attendance tracking
                </h3>

                <p>

                    Record daily attendance, check-in and
                    check-out times in one place.

                </p>

            </article>


            <!-- Feature 3 -->
            <article class="feature-card">

                <span class="feature-number">
                    03
                </span>

                <h3>
                    Leave management
                </h3>

                <p>

                    Submit leave requests and let administrators
                    review and update decisions.

                </p>

            </article>


        </section>


    </main>


    <footer>

        <p>
            © <?= date('Y') ?> STAFZEN. All rights reserved.
        </p>

        <p>
            Developed by : Yug Patel | Krishil Mistry
        </p>

    </footer>


</body>

</html>
