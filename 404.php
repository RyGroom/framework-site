<?php
get_header();
?>
<section class="c-hero c-notfound">
    <div class="container">
        <div class="col-lg-8 mx-auto text-center">
            <p class="c-eyebrow">Error 404</p>
            <h1 class="c-hero__heading">Page not found</h1>
            <p class="lead c-hero__text mx-auto">That page doesn't exist, or it moved.</p>
            <div class="d-flex flex-wrap justify-content-center gap-3 mt-4">
                <a class="btn btn-primary btn-lg" href="<?php echo esc_url( home_url( '/' ) ); ?>">Back to the homepage</a>
                <a class="btn btn-outline-dark btn-lg" href="<?php echo esc_url( home_url( '/features/' ) ); ?>">See all features</a>
            </div>
        </div>
    </div>
</section>
<?php
get_footer();
