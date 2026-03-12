<?php include '../components/cabecera.php'; ?>

<main>
    <!-- Hero Section -->
    <section class="about-hero py-5">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h1 class="display-4 mb-4">Sobre Nosotros</h1>
                    <p class="lead mb-4">En Rehabfine, nos dedicamos a proporcionar equipamiento de fisioterapia de alta calidad y servicios profesionales para mejorar la calidad de vida de nuestros clientes.</p>
                </div>
                <div class="col-lg-6">
                    <div class="text-center">
                        <img src="/tfg/rehabfine/public/assets/img/icono.webp" alt="Equipo Rehabfine" class="img-fluid rounded shadow">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Nuestros Valores -->
    <section class="our-values py-5">
        <div class="container">
            <h2 class="text-center mb-5">Nuestros Valores</h2>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="value-card text-center">
                        <i class="fas fa-heart mb-3 fa-2x text-primary"></i>
                        <h3 class="h5">Compromiso</h3>
                        <p>Dedicados a tu bienestar y recuperación con atención personalizada.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="value-card text-center">
                        <i class="fas fa-star mb-3 fa-2x text-primary"></i>
                        <h3 class="h5">Calidad</h3>
                        <p>Productos y servicios de primera calidad para garantizar los mejores resultados.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="value-card text-center">
                        <i class="fas fa-users mb-3 fa-2x text-primary"></i>
                        <h3 class="h5">Comunidad</h3>
                        <p>Construyendo una comunidad comprometida con la salud y el bienestar.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Clínicas Asociadas -->
    <section class="clinics py-5 bg-light">
        <div class="container">
            <h2 class="text-center mb-5">Clínicas Asociadas</h2>
            <div class="row justify-content-center">
                <div class="col-md-6">
                    <div class="clinic-card text-center p-4 bg-white rounded shadow-sm">
                        <img src="/tfg/rehabfine/public/assets/img/logoOcejon.PNG" alt="Logo Ocejón Fisioterapia" class="img-fluid mb-4">
                        <h3 class="h4 mb-3">Ocejón Fisioterapia</h3>
                        <div class="clinic-info">
                            <p class="mb-2">
                                <i class="fas fa-map-marker-alt text-primary me-2"></i>
                                C. de Sta. Rita, 7, Chamartín, 28002 Madrid
                            </p>
                            <p class="mb-2">
                                <i class="fas fa-phone text-primary me-2"></i>
                                <a href="tel:+34975213892" class="text-decoration-none">975 21 38 92</a>
                            </p>
                            <div class="map-container mt-4">
                                <iframe 
                                    src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3036.0461011664766!2d-3.6745!3d40.4489!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0xd422f0f6e6d0001%3A0x1a5cb9f44f6e8a9a!2sC.%20de%20Sta.%20Rita%2C%207%2C%20Chamartín%2C%2028002%20Madrid!5e0!3m2!1ses!2ses!4v1234567890"
                                    width="100%" 
                                    height="300" 
                                    style="border:0;" 
                                    allowfullscreen="" 
                                    loading="lazy" 
                                    referrerpolicy="no-referrer-when-downgrade">
                                </iframe>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Nuestro Equipo -->
    <section class="our-team py-5 bg-light">
        <div class="container">
            <h2 class="text-center mb-5">Nuestro Equipo</h2>
            <div class="row g-4 justify-content-center">
                <div class="col-md-4">
                    <div class="card team-card h-100">
                        <img src="/tfg/rehabfine/public/assets/img/dani.PNG" class="card-img-top" alt="Miembro del equipo" style="height: 250px; object-fit: contain;">
                        <div class="card-body text-center">
                            <h3 class="h5">Daniel Rubio</h3>
                            <p class="text-muted">Fisioterapeuta</p>
                            <ul class="list-unstyled">
                                <li>Graduado en fisioterapia</li>
                                <li>Especialista en puncion seca</li>
                                <li>Experto en ATM</li>
                                <li>Experto en terapia manual</li>
                                <li>Experto en Ecografía y Técnicas Avanzadas</li>
                                <li>Experto en ejercicio terapéutico</li>
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card team-card h-100">
                        <img src="/tfg/rehabfine/public/assets/img/mario.PNG" class="card-img-top" alt="Miembro del equipo" style="height: 250px; object-fit: contain;">
                        <div class="card-body text-center">
                            <h3 class="h5">Mario Mezquita</h3>
                            <p class="text-muted">Fisioterapeuta</p>
                            <ul class="list-unstyled">
                                <li>Graduado en fisioterapia</li>
                                <li>Especialista en puncion seca</li>
                                <li>Experto en Ecografía y Técnicas Avanzadas</li>
                                <li>Experto en ejercicio teerpéutico</li>
                                <li>Expecialista en pilates</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<?php include '../components/pie.php'; ?>