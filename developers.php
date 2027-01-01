
<?php

require_once 'includes/functions.php';

require_login();

page_header('Developers');

?>

<section class="developers-section">

    <div class="developers-intro">

        <div class="eyebrow">
            THE PEOPLE BEHIND STAFZEN
        </div>

        <h2>Meet the Developers</h2>

        <p>
            STAFZEN is designed and developed by a team
            passionate about technology and innovation.
        </p>

    </div>


    <div class="developers-grid">


        <!-- DEVELOPER 1 : YUG PATEL -->

        <div class="developer-card">

            <div class="developer-avatar">
                Y
            </div>

            <div class="developer-role">
                DEVELOPER
            </div>

            <h3>Yug Patel</h3>

            <div class="developer-email">

                <span class="email-label">
                    EMAIL ADDRESS : yugjp2007@gmail.com
                </span>

                <span class="email-value">
                    &nbsp;
                </span>

            </div>

            <a
                href="https://github.com/yugjp2007"
                target="_blank"
                rel="noopener noreferrer"
                class="github-profile-btn"
            >
                <span class="github-icon">⌘</span>
                Github Profile
                <span class="github-arrow">↗</span>
            </a>

        </div>


        <!-- DEVELOPER 2 : KRISHIL MYSTRY -->

        <div class="developer-card">

            <div class="developer-avatar">
                K
            </div>

            <div class="developer-role">
                DEVELOPER
            </div>

            <h3>Krishil Mistry</h3>

            <div class="developer-email">

                <span class="email-label">
                    EMAIL ADDRESS : krishilmistry03@gmail.com
                </span>

                <span class="email-value">
                    &nbsp;
                </span>

            </div>

            <a
                href="https://github.com/krishilmistry"
                target="_blank"
                rel="noopener noreferrer"
                class="github-profile-btn"
            >
                <span class="github-icon">⌘</span>
                Github Profile
                <span class="github-arrow">↗</span>
            </a>

        </div>


    </div>

</section>


<?php

page_footer();

?>
