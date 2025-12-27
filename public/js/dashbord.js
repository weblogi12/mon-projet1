// Configuration de l'API
const API_BASE_URL = '/api';

// État global de l'application
const AppState = {
    currentPage: 'dashboard',
    stats: null,
    clients: [],
    products: [],
    Factures: [],
    loading: false
};

// Utilitaires
const Utils = {
    formatCurrency(amount) {
        if (!amount) amount = 0;
        return new Intl.NumberFormat('fr-FR', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }).format(amount) + ' FCFA';
    },

    formatDate(dateString) {
        if (!dateString) return '-';
        const date = new Date(dateString);
        return new Intl.DateTimeFormat('fr-FR', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric'
        }).format(date);
    },

    showNotification(message, type = 'info') {
        const modal = new bootstrap.Modal(document.getElementById('notificationModal'));
        const body = document.getElementById('notificationModalBody');

        const iconMap = {
            'success': 'check-circle-fill text-success',
            'error': 'x-circle-fill text-danger',
            'warning': 'exclamation-triangle-fill text-warning',
            'info': 'info-circle-fill text-info'
        };

        body.innerHTML = `
            <div class="d-flex align-items-center">
                <i class="bi bi-${iconMap[type]} fs-1 me-3"></i>
                <p class="mb-0">${message}</p>
            </div>
        `;

        modal.show();
    },

    showLoader() {
        return `
            <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Chargement...</span>
                </div>
                <p class="mt-3">Chargement des données...</p>
            </div>
        `;
    },

    showError(message) {
        return `
            <div class="alert alert-danger" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                ${message}
            </div>
        `;
    },

    getTypeBadgeColor(type) {
        const colors = {
            'particulier': 'primary',
            'professionnel': 'success',
            'entreprise': 'info',
            'Particulier': 'primary',
            'Professionnel': 'success',
            'Entreprise': 'info'
        };
        return colors[type] || 'secondary';
    }
};

// Service API
const API = {
    async request(endpoint, options = {}) {
        try {
            const response = await fetch(`${API_BASE_URL}${endpoint}`, {
                ...options,
                headers: {
                    'Content-Type': 'application/json',
                    ...options.headers
                }
            });

            if (!response.ok) {
                throw new Error(`Erreur HTTP: ${response.status}`);
            }

            return await response.json();
        } catch (error) {
            console.error('Erreur API:', error);
            throw error;
        }
    },

    // Dashboard
    async getDashboardStats() {
        return await this.request('/dashboard/stats');
    },

    async getRecentClients() {
        return await this.request('/dashboard/recent/clients');
    },

    // Produits
    async getProducts(page = 1, limit = 20) {
        return await this.request(`/products?page=${page}&limit=${limit}`);
    },

    // Ventes
    async getVentes(page = 1, limit = 20) {
        return await this.request(`/ventes?page=${page}&limit=${limit}`);
    },

    async getVentesRecentes() {
        return await this.request('/ventes');
    },

    async getProductStats() {
        // CHANGEMENT : Utiliser la route dashboard au lieu de products
        return await this.request('/dashboard/products/stats');
    },

    async getProductsStockAlerte() {
        // CHANGEMENT : Utiliser la route dashboard au lieu de products
        return await this.request('/dashboard/products/stock/alerte');
    },

    async searchProducts(term) {
        // Route temporaire - recherche simplifiée
        try {
            const response = await this.getProductsStockAlerte();
            if (response.success) {
                const filtered = response.data.filter(product =>
                    product.reference.toLowerCase().includes(term.toLowerCase()) ||
                    product.nom.toLowerCase().includes(term.toLowerCase())
                );
                return {
                    success: true,
                    data: filtered,
                    count: filtered.length
                };
            }
            return response;
        } catch (error) {
            console.error('Erreur de recherche:', error);
            return { success: false, data: [], count: 0 };
        }
    },

    // Clients
    async getClients() {
        return await this.request('/clients');
    }
};

// Gestionnaire du Dashboard
const Dashboard = {
    async load() {
        const contentArea = document.getElementById('content-area');
        contentArea.innerHTML = Utils.showLoader();

        try {
            const [statsResponse, clientsResponse, productStatsResponse, alertesResponse] = await Promise.all([
                API.getDashboardStats(),
                API.getRecentClients(),
                API.getProductStats(),
                API.getProductsStockAlerte()
            ]);

            // Gérer les réponses partielles
            AppState.stats = statsResponse.success ? statsResponse.data : { stats: {} };
            AppState.clients = clientsResponse.success ? clientsResponse.data : [];
            AppState.productStats = productStatsResponse.success ? productStatsResponse.data : {
                total: 0,
                actifs: 0,
                valeur_stock: 0,
                alertes_stock: 0,
                rupture_stock: 0
            };
            AppState.alertes = alertesResponse.success ? alertesResponse.data : [];

            this.render();
        } catch (error) {
            console.error('Erreur:', error);
            contentArea.innerHTML = Utils.showError(
                'Impossible de charger les données du dashboard. Vérifiez que le serveur est démarré.'
            );
        }
    },

    render() {
        const stats = AppState.stats.stats || {};
        const clients = AppState.clients || [];
        const productStats = AppState.productStats || {};
        const alertes = AppState.alertes || [];

        document.getElementById('content-area').innerHTML = `
            <!-- Cartes de statistiques -->
            <div class="row g-4 mb-4">
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="stats-card">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="stats-label">CA Aujourd'hui</div>
                                <div class="stats-value">${stats.ca_jour?.formatted || '0,00 FCFA'}</div>
                                <div class="stats-change positive">
                                    <i class="bi bi-arrow-up"></i> +0%
                                </div>
                            </div>
                            <div class="stats-icon bg-primary">
                                <i class="bi bi-cash-coin"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="stats-card">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="stats-label">Produits en Stock</div>
                                <div class="stats-value">${productStats.total || 0}</div>
                                <div class="stats-info">
                                    ${productStats.actifs || 0} actifs
                                </div>
                            </div>
                            <div class="stats-icon bg-success">
                                <i class="bi bi-box-seam"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="stats-card">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="stats-label">Clients</div>
                                <div class="stats-value">${stats.clients || 0}</div>
                                <div class="stats-info">
                                    +${stats.nouveaux_clients_mois || 0} ce mois
                                </div>
                            </div>
                            <div class="stats-icon bg-info">
                                <i class="bi bi-people"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="stats-card">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="stats-label">Valeur Stock</div>
                                <div class="stats-value">${Utils.formatCurrency(productStats.valeur_stock || 0)}</div>
                                ${(productStats.alertes_stock || 0) > 0 ? `
                                    <div class="stats-change negative">
                                        <i class="bi bi-exclamation-triangle"></i> ${productStats.alertes_stock} alertes
                                    </div>
                                ` : '<div class="stats-info">Aucune alerte</div>'}
                            </div>
                            <div class="stats-icon bg-warning">
                                <i class="bi bi-box-seam"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Alertes de stock -->
            ${alertes.length > 0 ? `
            <div class="row mb-4">
                <div class="col-12">
                    <div class="alert alert-warning d-flex align-items-center" role="alert">
                        <i class="bi bi-exclamation-triangle-fill fs-4 me-3"></i>
                        <div>
                            <strong>Attention !</strong> ${alertes.length} produit(s) en alerte de stock.
                            <a href="#" onclick="Navigation.navigate('stock'); return false;" class="alert-link ms-2">
                                Voir les détails →
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            ` : ''}

            <!-- Statistiques -->
            <div class="row g-4 mb-4">
                <div class="col-12 col-md-6">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title mb-3">
                                <i class="bi bi-pie-chart me-2"></i>Clients par type
                            </h5>
                            <div class="row">
                                <div class="col-4 text-center">
                                    <div class="fs-2 text-primary">${stats.clients_par_type?.particulier || 0}</div>
                                    <div class="text-muted">Particuliers</div>
                                </div>
                                <div class="col-4 text-center">
                                    <div class="fs-2 text-success">${stats.clients_par_type?.professionnel || 0}</div>
                                    <div class="text-muted">Professionnels</div>
                                </div>
                                <div class="col-4 text-center">
                                    <div class="fs-2 text-info">${stats.clients_par_type?.entreprise || 0}</div>
                                    <div class="text-muted">Entreprises</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-6">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title mb-3">
                                <i class="bi bi-boxes me-2"></i>État du stock
                            </h5>
                            <div class="row">
                                <div class="col-4 text-center">
                                    <div class="fs-2 text-success">${productStats.actifs || 0}</div>
                                    <div class="text-muted">Actifs</div>
                                </div>
                                <div class="col-4 text-center">
                                    <div class="fs-2 text-warning">${productStats.alertes_stock || 0}</div>
                                    <div class="text-muted">Alertes</div>
                                </div>
                                <div class="col-4 text-center">
                                    <div class="fs-2 text-danger">${productStats.rupture_stock || 0}</div>
                                    <div class="text-muted">Ruptures</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Alertes détaillées -->
            ${alertes.length > 0 ? `
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">
                                <i class="bi bi-exclamation-triangle me-2 text-warning"></i>Produits en alerte
                            </h5>
                            <button class="btn btn-sm btn-outline-warning" onclick="Navigation.navigate('stock')">
                                Voir tout <i class="bi bi-arrow-right"></i>
                            </button>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Référence</th>
                                            <th>Produit</th>
                                            <th>Stock</th>
                                            <th>Seuil</th>
                                            <th>Prix</th>
                                            <th>État</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        ${alertes.slice(0, 5).map(product => `
                                            <tr>
                                                <td><strong>${product.reference || '-'}</strong></td>
                                                <td>${product.nom || 'Non spécifié'}</td>
                                                <td>
                                                    <span class="badge ${(product.stock_disponible || 0) === 0 ? 'bg-danger' : 'bg-warning'}">
                                                        ${product.stock_disponible || 0}
                                                    </span>
                                                </td>
                                                <td>${product.stock_alerte || 0}</td>
                                                <td>${Utils.formatCurrency(product.prix_ttc || 0)}</td>
                                                <td>
                                                    ${product.is_rupture_stock
                                                        ? '<span class="badge bg-danger">Rupture</span>'
                                                        : '<span class="badge bg-warning">Alerte</span>'
                                                    }
                                                </td>
                                            </tr>
                                        `).join('')}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            ` : ''}

            <!-- Clients récents -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">
                                <i class="bi bi-clock-history me-2"></i>Clients récents
                            </h5>
                            <button class="btn btn-sm btn-outline-primary" onclick="Navigation.navigate('clients')">
                                Voir tout <i class="bi bi-arrow-right"></i>
                            </button>
                        </div>
                        <div class="card-body">
                            ${clients.length > 0 ? `
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Référence</th>
                                                <th>Nom</th>
                                                <th>Téléphone</th>
                                                <th>Ville</th>
                                                <th>Type</th>
                                                <th>Date</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            ${clients.map(client => `
                                                <tr>
                                                    <td><strong>${client.reference || '-'}</strong></td>
                                                    <td>${client.nom_complet || client.nom || '-'}</td>
                                                    <td>${client.telephone || '-'}</td>
                                                    <td>${client.ville || '-'}</td>
                                                    <td>
                                                        <span class="badge bg-${Utils.getTypeBadgeColor(client.type_client)}">
                                                            ${client.type_client || 'Non spécifié'}
                                                        </span>
                                                    </td>
                                                    <td>${Utils.formatDate(client.created_at)}</td>
                                                </tr>
                                            `).join('')}
                                        </tbody>
                                    </table>
                                </div>
                            ` : `
                                <div class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox fs-1 d-block mb-3"></i>
                                    <p>Aucun client enregistré</p>
                                </div>
                            `}
                        </div>
                    </div>
                </div>
            </div>
        `;
    }
};

// Gestionnaire des produits
const Products = {
    async load() {
        const contentArea = document.getElementById('content-area');
        contentArea.innerHTML = Utils.showLoader();

        try {
            // Charger la liste complète des produits
            const response = await API.getProducts();

            if (response.success) {
                AppState.products = response.data;
                this.render();
            } else {
                throw new Error('Erreur lors du chargement des produits');
            }
        } catch (error) {
            console.error('Erreur:', error);
            contentArea.innerHTML = Utils.showError(
                'Impossible de charger la liste des produits.'
            );
        }
    },

    render() {
        const products = AppState.products;

        document.getElementById('content-area').innerHTML = `
            <div class="row mb-4">
                <div class="col-12">
                    <div class="input-group">
                        <span class="input-group-text">
                            <i class="bi bi-search"></i>
                        </span>
                        <input type="text" class="form-control" placeholder="Rechercher un produit..." id="product-search">
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="bi bi-box me-2"></i>Liste des produits (${products.length})
                    </h5>
                    <button class="btn btn-primary" onclick="Products.showCreateForm()">
                        <i class="bi bi-plus-circle me-1"></i> Nouveau produit
                    </button>
                </div>
                <div class="card-body">
                    ${products.length > 0 ? `
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Référence</th>
                                        <th>Nom</th>
                                        <th>Prix HT</th>
                                        <th>Prix TTC</th>
                                        <th>Stock</th>
                                        <th>Unité</th>
                                        <th>État</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    ${products.map(product => `
                                        <tr class="${product.is_stock_alerte ? 'table-warning' : ''}">
                                            <td><strong>${product.reference || '-'}</strong></td>
                                            <td>
                                                ${product.nom || 'Non spécifié'}
                                                ${product.is_rupture_stock ? '<span class="badge bg-danger ms-2">Rupture</span>' : ''}
                                                ${product.is_stock_alerte && !product.is_rupture_stock ? '<span class="badge bg-warning ms-2">Alerte</span>' : ''}
                                            </td>
                                            <td>${Utils.formatCurrency(product.prix_ht || 0)}</td>
                                            <td>${Utils.formatCurrency(product.prix_ttc || 0)}</td>
                                            <td>
                                                <span class="badge ${
                                                    product.is_rupture_stock ? 'bg-danger' :
                                                    product.is_stock_alerte ? 'bg-warning' :
                                                    'bg-success'
                                                }">
                                                    ${product.stock_disponible || 0}
                                                </span>
                                            </td>
                                            <td>${product.unite_vente || '-'}</td>
                                            <td>
                                                ${product.est_actif !== false
                                                    ? '<span class="badge bg-success">Actif</span>'
                                                    : '<span class="badge bg-secondary">Inactif</span>'
                                                }
                                            </td>
                                            <td>
                                                <button class="btn btn-sm btn-outline-primary" onclick="Products.viewDetails(${product.id || 0})">
                                                    <i class="bi bi-eye"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    `).join('')}
                                </tbody>
                            </table>
                        </div>
                    ` : `
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-inbox fs-1 d-block mb-3"></i>
                            <p>Aucun produit enregistré</p>
                            <button class="btn btn-primary mt-3" onclick="Products.showCreateForm()">
                                <i class="bi bi-plus-circle me-1"></i> Ajouter un produit
                            </button>
                        </div>
                    `}
                </div>
            </div>
        `;

        const searchInput = document.getElementById('product-search');
        if (searchInput) {
            searchInput.addEventListener('input', (e) => this.handleSearch(e.target.value));
        }
    },

    async handleSearch(term) {
        if (term.length < 2) {
            const response = await API.getProducts();
            if (response.success) {
                AppState.products = response.data;
                this.render();
            }
            return;
        }

        try {
            const response = await API.searchProducts(term);
            if (response.success) {
                AppState.products = response.data;
                this.render();
            }
        } catch (error) {
            console.error('Erreur de recherche:', error);
        }
    },

    showCreateForm() {
        Utils.showNotification('Formulaire de création en développement', 'info');
    },

    viewDetails(id) {
        Utils.showNotification(`Affichage des détails du produit #${id}`, 'info');
    }
};

// Gestionnaire du stock
const Stock = {
    async load() {
        const contentArea = document.getElementById('content-area');
        contentArea.innerHTML = Utils.showLoader();

        try {
            const response = await API.getProductsStockAlerte();

            if (response.success) {
                AppState.alertes = response.data;
                this.render();
            } else {
                throw new Error('Erreur lors du chargement');
            }
        } catch (error) {
            console.error('Erreur:', error);
            contentArea.innerHTML = Utils.showError(
                'Impossible de charger les alertes de stock.'
            );
        }
    },

    render() {
        const alertes = AppState.alertes || [];
        const ruptures = alertes.filter(p => p.is_rupture_stock);
        const warnings = alertes.filter(p => !p.is_rupture_stock);

        document.getElementById('content-area').innerHTML = `
            <div class="row g-4 mb-4">
                <div class="col-12 col-md-6">
                    <div class="stats-card">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="stats-label">Produits en alerte</div>
                                <div class="stats-value text-warning">${warnings.length}</div>
                                <div class="stats-info">Stock faible</div>
                            </div>
                            <div class="stats-icon bg-warning">
                                <i class="bi bi-exclamation-triangle"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-6">
                    <div class="stats-card">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="stats-label">Ruptures de stock</div>
                                <div class="stats-value text-danger">${ruptures.length}</div>
                                <div class="stats-info">Stock épuisé</div>
                            </div>
                            <div class="stats-icon bg-danger">
                                <i class="bi bi-x-circle"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            ${ruptures.length > 0 ? `
            <div class="card mb-4">
                <div class="card-header bg-danger text-white">
                    <h5 class="mb-0">
                        <i class="bi bi-x-circle me-2"></i>Ruptures de stock (${ruptures.length})
                    </h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Référence</th>
                                    <th>Produit</th>
                                    <th>Prix TTC</th>
                                    <th>Unité</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${ruptures.map(product => `
                                    <tr>
                                        <td><strong>${product.reference || '-'}</strong></td>
                                        <td>${product.nom || 'Non spécifié'}</td>
                                        <td>${Utils.formatCurrency(product.prix_ttc || 0)}</td>
                                        <td>${product.unite_vente || 'unité'}</td>
                                    </tr>
                                `).join('')}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            ` : ''}

            ${warnings.length > 0 ? `
            <div class="card">
                <div class="card-header bg-warning">
                    <h5 class="mb-0">
                        <i class="bi bi-exclamation-triangle me-2"></i>Alertes de stock (${warnings.length})
                    </h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Référence</th>
                                    <th>Produit</th>
                                    <th>Stock actuel</th>
                                    <th>Seuil</th>
                                    <th>Prix TTC</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${warnings.map(product => `
                                    <tr>
                                        <td><strong>${product.reference || '-'}</strong></td>
                                        <td>${product.nom || 'Non spécifié'}</td>
                                        <td>
                                            <span class="badge bg-warning">
                                                ${product.stock_disponible || 0} ${product.unite_vente || 'unité'}
                                            </span>
                                        </td>
                                        <td>${product.stock_alerte || 0}</td>
                                        <td>${Utils.formatCurrency(product.prix_ttc || 0)}</td>
                                    </tr>
                                `).join('')}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            ` : `
            <div class="alert alert-success">
                <i class="bi bi-check-circle-fill me-2"></i>
                <strong>Excellent !</strong> Aucune alerte de stock.
            </div>
            `}
        `;
    }
};

// Gestionnaire des clients
const Clients = {
    async load() {
        const contentArea = document.getElementById('content-area');
        contentArea.innerHTML = Utils.showLoader();

        try {
            const response = await API.getClients();

            if (response.success) {
                AppState.clients = response.data;
                this.render();
            } else {
                throw new Error('Erreur lors du chargement des clients');
            }
        } catch (error) {
            console.error('Erreur:', error);
            contentArea.innerHTML = Utils.showError(
                'Impossible de charger la liste des clients.'
            );
        }
    },

    render() {
        const clients = AppState.clients || [];

        document.getElementById('content-area').innerHTML = `
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="bi bi-people me-2"></i>Liste des clients (${clients.length})
                    </h5>
                    <button class="btn btn-primary" onclick="Clients.showCreateForm()">
                        <i class="bi bi-plus-circle me-1"></i> Nouveau client
                    </button>
                </div>
                <div class="card-body">
                    ${clients.length > 0 ? `
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Référence</th>
                                        <th>Nom</th>
                                        <th>Email</th>
                                        <th>Téléphone</th>
                                        <th>Ville</th>
                                        <th>Type</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    ${clients.map(client => `
                                        <tr>
                                            <td><strong>${client.reference || '-'}</strong></td>
                                            <td>${client.nom_complet || client.nom || '-'}</td>
                                            <td>${client.email || '-'}</td>
                                            <td>${client.telephone || '-'}</td>
                                            <td>${client.ville || '-'}</td>
                                            <td>
                                                <span class="badge bg-${Utils.getTypeBadgeColor(client.type_client)}">
                                                    ${client.type_client || 'Non spécifié'}
                                                </span>
                                            </td>
                                            <td>
                                                <button class="btn btn-sm btn-outline-primary" onclick="Clients.viewDetails(${client.id || 0})">
                                                    <i class="bi bi-eye"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    `).join('')}
                                </tbody>
                            </table>
                        </div>
                    ` : `
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-inbox fs-1 d-block mb-3"></i>
                            <p>Aucun client enregistré</p>
                        </div>
                    `}
                </div>
            </div>
        `;
    },

    showCreateForm() {
        Utils.showNotification('Formulaire de création en développement', 'info');
    },

    viewDetails(id) {
        Utils.showNotification(`Affichage des détails du client #${id}`, 'info');
    }
};

// Gestionnaire des ventes
const Sales = {
    async load() {
        const contentArea = document.getElementById('content-area');
        contentArea.innerHTML = Utils.showLoader();

        try {
            const response = await API.getVentes();

            if (response.success) {
                AppState.ventes = response.data;
                this.render();
            } else {
                throw new Error('Erreur lors du chargement des ventes');
            }
        } catch (error) {
            console.error('Erreur:', error);
            contentArea.innerHTML = Utils.showError(
                'Impossible de charger la liste des ventes.'
            );
        }
    },

    render() {
        const ventes = AppState.ventes || [];
        document.getElementById('content-area').innerHTML = `
            <div class="actions-section mb-3">
                <h5>Actions Ventes</h5>
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <button class="btn btn-outline-primary" onclick="Ventes.showCaisse()">💳 Caisse (POS)</button>
                    <button class="btn btn-outline-secondary" onclick="Ventes.showHistorique()">📋 Historique ventes</button>
                    <button class="btn btn-outline-warning" onclick="Ventes.showGestionCaisse()">🧾 Gestion de caisse</button>
                    <button class="btn btn-outline-danger" onclick="Ventes.showRetoursAvoirs()">↩️ Retours & Avoirs</button>
                    <button class="btn btn-outline-info" onclick="Ventes.showFactures()">📄 Factures</button>
                    <button class="btn btn-primary" onclick="Ventes.showNouvelleFacture()">➕ Nouvelle facture</button>
                </div>
            </div>

            <div class="row mb-4">
                <div class="col-12">
                    <div class="input-group">
                        <span class="input-group-text">
                            <i class="bi bi-search"></i>
                        </span>
                        <input type="text" class="form-control" placeholder="Rechercher une vente..." id="vente-search">
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="bi bi-cart me-2"></i>Liste des ventes (${ventes.length})
                    </h5>
                    <button class="btn btn-primary" onclick="Sales.showCreateForm()">
                        <i class="bi bi-plus-circle me-1"></i> Nouvelle vente
                    </button>
                </div>
                <div class="card-body">
                    ${ventes.length > 0 ? `
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Ticket</th>
                                        <th>Date</th>
                                        <th>Client</th>
                                        <th>Type</th>
                                        <th>Montant</th>
                                        <th>Statut</th>
                                        <th>Mode paiement</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    ${ventes.map(vente => `
                                        <tr>
                                            <td><strong>${vente.numero_ticket}</strong></td>
                                            <td>${Utils.formatDate(vente.date_vente)}</td>
                                            <td>${vente.client_id ? 'Client #' + vente.client_id : 'Comptoir'}</td>
                                            <td>
                                                <span class="badge bg-info">${vente.type_vente}</span>
                                            </td>
                                            <td>${Utils.formatCurrency(vente.montant_total)}</td>
                                            <td>
                                                <span class="badge bg-${this.getStatusBadgeColor(vente.statut)}">
                                                    ${vente.statut}
                                                </span>
                                            </td>
                                            <td>${vente.mode_paiement}</td>
                                            <td>
                                                <button class="btn btn-sm btn-outline-primary" onclick="Sales.viewDetails('${vente.numero_ticket}')">
                                                    <i class="bi bi-eye"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    `).join('')}
                                </tbody>
                            </table>
                        </div>
                    ` : `
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-inbox fs-1 d-block mb-3"></i>
                            <p>Aucune vente enregistrée</p>
                        </div>
                    `}
                </div>
            </div>
        `;
    },

    getStatusBadgeColor(status) {
        const colors = {
            'en_cours': 'warning',
            'validee': 'success',
            'annulee': 'danger'
        };
        return colors[status] || 'secondary';
    },

    showCreateForm() {
        Utils.showNotification('Formulaire de création de vente en développement', 'info');
    },

    viewDetails(numeroTicket) {
        Utils.showNotification(`Affichage des détails de la vente #${numeroTicket}`, 'info');
    }
};

// Gestionnaire de navigation
const Navigation = {
    navigate(page) {
        AppState.currentPage = page;

        document.querySelectorAll('.sidebar .nav-link').forEach(link => {
            link.classList.remove('active');
        });
        document.getElementById(`nav-${page}`)?.classList.add('active');

        const titles = {
            'dashboard': 'Tableau de bord',
            'clients': 'Gestion des clients',
            'products': 'Gestion des produits',
            'sales': 'Ventes',
            'suppliers': 'Fournisseurs',
            'stock': 'Alertes de stock',
            'invoices': 'Factures',
            'reports': 'Rapports'
        };

        const subtitles = {
            'dashboard': 'Bonjour Jean, voici un aperçu de votre activité.',
            'clients': 'Gérez vos clients et leurs informations.',
            'products': 'Gérez votre catalogue de produits.',
            'stock': 'Surveillez vos alertes et ruptures de stock.',
        };

        document.getElementById('page-title').textContent = titles[page] || page;
        document.getElementById('page-subtitle').textContent = subtitles[page] || '';

        switch(page) {
            case 'dashboard':
                Dashboard.load();
                break;
            case 'clients':
                Clients.load();
                break;
            case 'products':
                Products.load();
                break;
            case 'sales':
                Sales.load();
                break;
            case 'stock':
                Stock.load();
                break;
            case 'invoices':
                Factures.load();
                break;

            default:
                document.getElementById('content-area').innerHTML = `
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        Cette section est en développement.
                    </div>
                `;
        }
    }
};

// Initialisation
document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 Application SYGES démarrée');

    const navLinks = {
        'dashboard': 'nav-dashboard',
        'clients': 'nav-clients',
        'products': 'nav-products',
        'sales': 'nav-sales',
        'suppliers': 'nav-suppliers',
        'stock': 'nav-stock',
        'invoices': 'nav-invoices',
        'reports': 'nav-reports'
    };

    Object.entries(navLinks).forEach(([page, id]) => {
        const element = document.getElementById(id);
        if (element) {
            element.addEventListener('click', (e) => {
                e.preventDefault();
                Navigation.navigate(page);
            });
        }
    });

    document.getElementById('new-client-btn')?.addEventListener('click', (e) => {
        e.preventDefault();
        Clients.showCreateForm();
    });

    document.getElementById('new-product-btn')?.addEventListener('click', (e) => {
        e.preventDefault();
        Products.showCreateForm();
    });

    // Charger le dashboard par défaut
    Dashboard.load();
});
