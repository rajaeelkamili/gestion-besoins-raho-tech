        </div><!-- Fin col-12 -->
        </div><!-- Fin row -->
        </div><!-- Fin container-fluid -->

        <!-- Footer -->
        <footer class="mt-5 py-4">
            <div class="container">
                <div class="row align-items-center">
                    <div class="col-md-6 text-center text-md-start mb-3 mb-md-0">
                        <div class="d-flex align-items-center justify-content-center justify-content-md-start mb-2">
                            <div style="
                        width: 35px;
                        height: 35px;
                        background: linear-gradient(135deg, #1e3a8a, #3b82f6);
                        border-radius: 8px;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        margin-right: 10px;
                    ">
                                <i class="fas fa-clipboard-list" style="color: white; font-size: 16px;"></i>
                            </div>
                            <div>
                                <strong style="color: white; font-size: 1.1rem; letter-spacing: 0.5px;">
                                    RaHo Tech
                                </strong>
                            </div>
                        </div>
                        <p class="mb-1" style="color: rgba(255,255,255,0.7); font-size: 0.9rem;">
                            Système de Gestion des Besoins
                        </p>
                        <p class="mb-0" style="color: rgba(255,255,255,0.5); font-size: 0.85rem;">
                            &copy; <?= date('Y') ?> Développé par <strong>Rajae & Houda</strong>
                        </p>
                    </div>

                    <div class="col-md-6 text-center text-md-end">
                        <p class="mb-2" style="color: rgba(255,255,255,0.7); font-size: 0.9rem;">
                            <i class="fas fa-code me-2" style="color: #60a5fa;"></i>
                            PHP • MySQL • Bootstrap 5
                        </p>
                        <div class="d-flex justify-content-center justify-content-md-end gap-3">
                            <a href="#"
                                class="text-decoration-none"
                                style="color: rgba(255,255,255,0.6); transition: all 0.3s;"
                                onmouseover="this.style.color='#60a5fa'; this.style.transform='translateY(-2px)';"
                                onmouseout="this.style.color='rgba(255,255,255,0.6)'; this.style.transform='translateY(0)';">
                                <i class="fab fa-github fa-lg"></i>
                            </a>
                            <a href="#"
                                class="text-decoration-none"
                                style="color: rgba(255,255,255,0.6); transition: all 0.3s;"
                                onmouseover="this.style.color='#60a5fa'; this.style.transform='translateY(-2px)';"
                                onmouseout="this.style.color='rgba(255,255,255,0.6)'; this.style.transform='translateY(0)';">
                                <i class="fas fa-envelope fa-lg"></i>
                            </a>
                            <a href="#"
                                class="text-decoration-none"
                                style="color: rgba(255,255,255,0.6); transition: all 0.3s;"
                                onmouseover="this.style.color='#60a5fa'; this.style.transform='translateY(-2px)';"
                                onmouseout="this.style.color='rgba(255,255,255,0.6)'; this.style.transform='translateY(0)';">
                                <i class="fas fa-question-circle fa-lg"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <hr style="border-color: rgba(59, 130, 246, 0.2); margin: 1.5rem 0 1rem;">

                <div class="row">
                    <div class="col-12 text-center">
                        <p class="mb-0" style="color: rgba(255,255,255,0.5); font-size: 0.8rem;">
                            <i class="fas fa-shield-alt me-1" style="color: #60a5fa;"></i>
                            Plateforme sécurisée • Toutes vos données sont protégées
                        </p>
                    </div>
                </div>
            </div>
        </footer>

        <!-- Scripts Bootstrap -->
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

        <script>
            document.addEventListener('hidden.bs.modal', function() {
                document.body.classList.remove('modal-open');
                const backdrops = document.querySelectorAll('.modal-backdrop');
                backdrops.forEach(b => b.remove());
            });
        </script>

        <!-- Scripts personnalisés -->
        <script>
            // Auto-fermer les alertes après 5 secondes
            document.addEventListener('DOMContentLoaded', function() {
                const alerts = document.querySelectorAll('.alert:not(.alert-permanent)');
                alerts.forEach(alert => {
                    setTimeout(() => {
                        const bsAlert = new bootstrap.Alert(alert);
                        bsAlert.close();
                    }, 5000);
                });

                // Animation des cartes au scroll
                const observerOptions = {
                    threshold: 0.1,
                    rootMargin: '0px 0px -50px 0px'
                };

                const observer = new IntersectionObserver(function(entries) {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            entry.target.style.animation = 'fadeInUp 0.6s ease forwards';
                            observer.unobserve(entry.target);
                        }
                    });
                }, observerOptions);

                document.querySelectorAll('.card, .stat-card').forEach(card => {
                    observer.observe(card);
                });

                // Effet de particules flottantes
                createFloatingParticles();
            });

            // Fonction pour créer des particules flottantes
            function createFloatingParticles() {
                const particleCount = 15;
                const body = document.body;

                for (let i = 0; i < particleCount; i++) {
                    const particle = document.createElement('div');
                    particle.style.position = 'fixed';
                    particle.style.width = (Math.random() * 4 + 2) + 'px';
                    particle.style.height = particle.style.width;
                    particle.style.background = 'rgba(59, 130, 246, 0.3)';
                    particle.style.borderRadius = '50%';
                    particle.style.left = Math.random() * 100 + '%';
                    particle.style.top = Math.random() * 100 + '%';
                    particle.style.pointerEvents = 'none';
                    particle.style.zIndex = '1';

                    const duration = Math.random() * 20 + 10;
                    const delay = Math.random() * 5;

                    particle.style.animation = `floatParticle ${duration}s linear ${delay}s infinite`;

                    body.appendChild(particle);
                }
            }

            // Animation CSS pour les particules
            const style = document.createElement('style');
            style.textContent = `
    @keyframes floatParticle {
        0% {
            transform: translateY(0) translateX(0);
            opacity: 0;
        }
        10% {
            opacity: 1;
        }
        90% {
            opacity: 1;
        }
        100% {
            transform: translateY(-100vh) translateX(${Math.random() * 200 - 100}px);
            opacity: 0;
        }
    }
`;
            document.head.appendChild(style);

            // Confirmation avant suppression
            document.querySelectorAll('[data-confirm]').forEach(element => {
                element.addEventListener('click', function(e) {
                    if (!confirm(this.getAttribute('data-confirm'))) {
                        e.preventDefault();
                    }
                });
            });

            // Tooltips Bootstrap
            var tooltipTriggerList = [].slice.call(
                document.querySelectorAll('[data-bs-toggle="tooltip"]')
            );
            var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
        </script>

        <!-- Chart.js pour les graphiques -->
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <script>
            // Configuration globale des graphiques
            Chart.defaults.font.family = "'Inter', sans-serif";
            Chart.defaults.color = '#6c757d';

            // Fonction utilitaire pour créer un dégradé
            function createGradient(ctx, color1, color2) {
                const gradient = ctx.createLinearGradient(0, 0, 0, 400);
                gradient.addColorStop(0, color1);
                gradient.addColorStop(1, color2);
                return gradient;
            }
        </script>

        </body>

        </html>