// Ventes Management Application
const VENTES_API_BASE = '/api/ventes';

const Ventes = {
    currentVente: null,
    currentLignes: [],
    stats: null,
    actions: [],
    recent: [],

    // Make API requests
    async request(endpoint, options = {}) {
        const url = VENTES_API_BASE + endpoint;
        const defaultOptions = {
            method: 'GET',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            }
        };

        const config = { ...defaultOptions, ...options };

        try {
            const response = await fetch(url, config);
            if (!response.ok) {
                const error = await response.json().catch(() => ({ message: 'HTTP ' + response.status }));
                throw new Error(error.message || 'API Error: ' + response.status);
            }
            return await response.json();
        } catch (error) {
            console.error('API Error:', error);
            throw error;
        }
    },

    // Load dashboard data
    async load() {
        try {
            document.getElementById('content-area').innerHTML = Utils.showLoader();

            // Load interface init (contains stats, actions, recent) and normalize
            const interfaceResp = await this.request('/interface/init');
            const payload = (interfaceResp && interfaceResp.data) ? interfaceResp.data : {};

            const statsRaw = payload.stats || {};
            // Normalize stats to the shape expected by render()
            this.stats = {
                ventes_jour: statsRaw.ventes_jour ?? 0,
                montant_jour: (statsRaw.ca_jour && (statsRaw.ca_jour.valeur ?? statsRaw.ca_jour)) || 0,
                total_ventes: statsRaw.total_ventes ?? statsRaw.total_ventes ?? 0,
                ca_total: statsRaw.ca_annee ?? statsRaw.ca_mois ?? 0,
                panier_moyen: (statsRaw.panier_moyen && (statsRaw.panier_moyen.valeur ?? statsRaw.panier_moyen)) || 0
            };

            this.actions = payload.actions || (await this.request('/interface/actions')).data || [];
            this.recent = payload.recent_sales || (await this.request('/interface/recent')).data || [];

            this.render(this.stats, this.actions, this.recent);
        } catch (error) {
            document.getElementById('content-area').innerHTML = Utils.showError('Erreur: ' + error.message);
            console.error('Ventes.load error:', error);
        }
    },

    // Render dashboard
    render(stats, actions, recent) {
        const container = document.getElementById('content-area');

        let html = `
            <div class="dashboard-container">
                <h1>Gestion des Ventes</h1>

                <!-- Stats Cards -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-label">Ventes Aujourd'hui</div>
                        <div class="stat-value">${stats.ventes_jour || 0}</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">Montant du Jour</div>
                        <div class="stat-value">${Utils.formatCurrency(stats.montant_jour || 0)}</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">Ventes Totales</div>
                        <div class="stat-value">${stats.total_ventes || 0}</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">Chiffre d'Affaires</div>
                        <div class="stat-value">${Utils.formatCurrency(stats.ca_total || 0)}</div>
                    </div>
                </div>

                <!-- Actions Grid -->
                <div class="actions-section">
                    <h2>Actions Rapides</h2>
                    <div class="actions-grid">
        `;

        const actionsList = [
            { id: 'caisse', icon: '💳', title: 'Caisse (POS)', description: 'Point de vente rapide' },
            { id: 'nouvelle', icon: '➕', title: 'Nouvelle Facture', description: 'Créer une nouvelle facture/vente' },
            { id: 'historique', icon: '📋', title: 'Historique', description: 'Voir toutes les ventes' },
            { id: 'gestion_caisse', icon: '🧾', title: 'Gestion de Caisse', description: 'Ouverture / fermeture de caisse' },
            { id: 'retours', icon: '↩️', title: 'Retours & Avoirs', description: 'Gérer retours et avoirs' },
            { id: 'factures', icon: '📄', title: 'Factures', description: 'Gérer et télécharger les factures' },
            { id: 'statistiques', icon: '📊', title: 'Statistiques', description: 'Analyser les ventes' },
            { id: 'print', icon: '🖨️', title: 'Impression', description: 'Imprimer les documents' }
        ];

        actionsList.forEach(action => {
            html += `
                <div class="action-card" onclick="Ventes.handleAction('${action.id}')">
                    <div class="action-icon">${action.icon}</div>
                    <div class="action-title">${action.title}</div>
                    <div class="action-description">${action.description}</div>
                </div>
            `;
        });

        html += `
                    </div>
                </div>

                <!-- Recent Ventes -->
                <div class="recent-section">
                    <h2>Ventes Récentes</h2>
                    <table class="ventes-table">
                        <thead>
                            <tr>
                                <th>Numéro</th>
                                <th>Client</th>
                                <th>Montant</th>
                                <th>Statut</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
        `;

        if (recent && recent.length > 0) {
            recent.forEach(vente => {
                html += `
                    <tr>
                        <td>${vente.numero_ticket || vente.id}</td>
                        <td>${vente.client_nom || 'Comptoir'}</td>
                        <td>${Utils.formatCurrency(vente.montant_total)}</td>
                        <td><span class="badge ${this.getStatutBadgeClass(vente.statut)}">${this.getStatutLabel(vente.statut)}</span></td>
                        <td>${Utils.formatDate(vente.created_at)}</td>
                        <td>
                            <button class="btn-small" onclick="Ventes.viewDetails(${vente.id})">Détails</button>
                            <button class="btn-small" onclick="Ventes.printVente(${vente.id})">Imprimer</button>
                        </td>
                    </tr>
                `;
            });
        } else {
            html += '<tr><td colspan="6">Aucune vente récente</td></tr>';
        }

        html += `
                        </tbody>
                    </table>
                </div>
            </div>

            <style>
                .dashboard-container {
                    padding: 20px;
                    max-width: 1200px;
                    margin: 0 auto;
                }

                .stats-grid {
                    display: grid;
                    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                    gap: 15px;
                    margin: 20px 0;
                }

                .stat-card {
                    background: white;
                    border-radius: 8px;
                    padding: 20px;
                    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
                    border-left: 4px solid #007bff;
                }

                .stat-label {
                    font-size: 12px;
                    color: #666;
                    text-transform: uppercase;
                    margin-bottom: 10px;
                }

                .stat-value {
                    font-size: 24px;
                    font-weight: bold;
                    color: #333;
                }

                .actions-grid {
                    display: grid;
                    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
                    gap: 15px;
                    margin: 20px 0;
                }

                .action-card {
                    background: white;
                    border-radius: 8px;
                    padding: 20px;
                    text-align: center;
                    cursor: pointer;
                    transition: all 0.3s ease;
                    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
                }

                .action-card:hover {
                    transform: translateY(-5px);
                    box-shadow: 0 4px 8px rgba(0,0,0,0.15);
                }

                .action-icon {
                    font-size: 32px;
                    margin-bottom: 10px;
                }

                .action-title {
                    font-weight: bold;
                    margin-bottom: 5px;
                }

                .action-description {
                    font-size: 12px;
                    color: #666;
                }

                .ventes-table {
                    width: 100%;
                    border-collapse: collapse;
                    margin-top: 20px;
                    background: white;
                    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
                }

                .ventes-table thead {
                    background: #f5f5f5;
                }

                .ventes-table th, .ventes-table td {
                    padding: 12px;
                    text-align: left;
                    border-bottom: 1px solid #ddd;
                }

                .ventes-table tr:hover {
                    background: #f9f9f9;
                }

                .badge {
                    padding: 4px 8px;
                    border-radius: 4px;
                    font-size: 12px;
                    font-weight: bold;
                }

                .badge.badge-en_cours {
                    background: #ffc107;
                    color: #333;
                }

                .badge.badge-validee {
                    background: #28a745;
                    color: white;
                }

                .badge.badge-annulee {
                    background: #dc3545;
                    color: white;
                }

                .btn-small {
                    padding: 4px 8px;
                    margin: 0 2px;
                    font-size: 12px;
                    cursor: pointer;
                }

                h1, h2 {
                    color: #333;
                    margin: 20px 0 10px 0;
                }
            </style>
        `;

        container.innerHTML = html;
    },

    // Handle action clicks
    handleAction(actionId) {
        switch(actionId) {
            case 'caisse':
                this.showCaisse();
                break;
            case 'nouvelle':
                if (typeof Factures !== 'undefined' && Factures.showCreateForm) {
                    Factures.showCreateForm();
                } else {
                    this.showNouvelleFacture();
                }
                break;
            case 'historique':
                this.showHistorique();
                break;
            case 'statistiques':
                this.showStatistiques();
                break;
            case 'gestion_caisse':
                this.showGestionCaisse();
                break;
            case 'retours':
                this.showRetoursAvoirs();
                break;
            case 'factures':
                this.showFactures();
                break;
            case 'print':
                this.showPrintDialog();
                break;
            default:
                Utils.showNotification('Action non implémentée');
        }
    },

    // POS / Caisse (simple frontend implementation)
    posCart: [],
    addToCart(item) {
        const existing = this.posCart.find(i => i.code === item.code);
        if (existing) existing.qty += item.qty;
        else this.posCart.push(item);
        this.renderCart();
    },

    renderCart() {
        const rows = this.posCart.map(i => `
            <tr>
                <td>${i.code}</td>
                <td>${i.name}</td>
                <td>${i.qty}</td>
                <td>${Utils.formatCurrency(i.price)}</td>
                <td>${Utils.formatCurrency(i.price * i.qty)}</td>
            </tr>
        `).join('');
        document.getElementById('posCartBody').innerHTML = rows || '<tr><td colspan="5">Panier vide</td></tr>';
        const total = this.posCart.reduce((s, it) => s + (it.price * it.qty), 0);
        document.getElementById('posTotal').textContent = Utils.formatCurrency(total);
    },

    async checkoutPOS() {
        if (this.posCart.length === 0) return Utils.showNotification('Panier vide');
        const payload = {
            client_nom: 'Comptoir',
            lignes: this.posCart.map(i => ({ description: i.name, quantite: i.qty, prix_unitaire_ht: i.price }))
        };

        try {
            Utils.showLoader(true);
            const created = await this.request('/', { method: 'POST', body: JSON.stringify(payload) });
            Utils.showNotification('Vente créée (POS)');
            this.posCart = [];
            this.showCaisse();
            if (created && created.id) this.viewDetails(created.id);
        } catch (e) {
            Utils.showError('Erreur lors du paiement: ' + e.message);
        } finally {
            Utils.showLoader(false);
        }
    },

    showCaisse() {
        const container = document.getElementById('content-area');
        const html = `
            <div class="page-container">
                <h1>Caisse (POS)</h1>
                <div style="display:flex;gap:20px;align-items:flex-start;">
                    <div style="flex:1">
                        <input id="posCode" placeholder="Code produit / Recherche" style="width:100%;padding:8px;margin-bottom:8px;">
                        <input id="posQty" type="number" value="1" style="width:80px;padding:8px;margin-bottom:8px;">
                        <button id="posAddBtn" class="btn">Ajouter</button>

                        <h3>Panier</h3>
                        <table class="ventes-table">
                            <thead><tr><th>Code</th><th>Article</th><th>Qté</th><th>PU</th><th>Montant</th></tr></thead>
                            <tbody id="posCartBody"><tr><td colspan="5">Panier vide</td></tr></tbody>
                        </table>
                    </div>
                    <div style="width:320px;background:#fff;padding:15px;border-radius:6px;box-shadow:0 2px 4px rgba(0,0,0,0.05);">
                        <h3>Récapitulatif</h3>
                        <p>Total: <strong id="posTotal">0,00</strong></p>
                        <button onclick="Ventes.checkoutPOS()" class="btn btn-success">Payer</button>
                        <button onclick="Ventes.posCart=[];Ventes.renderCart()" class="btn">Vider</button>
                    </div>
                </div>
                <button onclick="Ventes.load()" style="margin-top:15px;">← Retour</button>
            </div>
        `;
        container.innerHTML = html;

        document.getElementById('posAddBtn').addEventListener('click', () => {
            const code = document.getElementById('posCode').value.trim();
            const qty = parseInt(document.getElementById('posQty').value, 10) || 1;
            if (!code) return Utils.showNotification('Saisir un code ou nom');
            // Try to fetch product by code/name from API, fallback to a stub
            this.request(`/produits?search=${encodeURIComponent(code)}`).then(res => {
                const prod = (res && res.length && res[0]) || { code, name: code, price: 0 };
                this.addToCart({ code: prod.code || code, name: prod.name || code, qty, price: prod.price || prod.prix_unitaire_ht || 0 });
            }).catch(() => {
                this.addToCart({ code, name: code, qty, price: 0 });
            });
        });
    },

    // Gestion de caisse (ouverture/fermeture) - simple frontend state
    showGestionCaisse() {
        const state = JSON.parse(localStorage.getItem('caisse_state') || '{}');
        const ouvert = !!state.ouvert;
        const montant = state.montant || 0;
        const container = document.getElementById('content-area');
        container.innerHTML = `
            <div class="page-container">
                <h1>Gestion de Caisse</h1>
                <p>État: <strong>${ouvert ? 'Ouvert' : 'Fermé'}</strong></p>
                <p>Solde d'ouverture: <strong>${Utils.formatCurrency(montant)}</strong></p>
                <div>
                    <input id="caisseMontant" type="number" value="${montant}" style="padding:8px;width:200px;">
                    <button id="caisseOpenBtn" class="btn">Ouvrir</button>
                    <button id="caisseCloseBtn" class="btn">Fermer</button>
                </div>
                <button onclick="Ventes.load()" style="margin-top:15px;">← Retour</button>
            </div>
        `;

        document.getElementById('caisseOpenBtn').addEventListener('click', () => {
            const m = parseFloat(document.getElementById('caisseMontant').value) || 0;
            localStorage.setItem('caisse_state', JSON.stringify({ ouvert: true, montant: m, opened_at: new Date().toISOString() }));
            Utils.showNotification('Caisse ouverte');
            this.showGestionCaisse();
        });

        document.getElementById('caisseCloseBtn').addEventListener('click', () => {
            localStorage.setItem('caisse_state', JSON.stringify({ ouvert: false, montant: 0, closed_at: new Date().toISOString() }));
            Utils.showNotification('Caisse fermée');
            this.showGestionCaisse();
        });
    },

    // Retours & Avoirs (simple listing and creation)
    showRetoursAvoirs() {
        const container = document.getElementById('content-area');
        container.innerHTML = `
            <div class="page-container">
                <h1>Retours & Avoirs</h1>
                <p>Gérer les retours clients et émettre des avoirs.</p>
                <div style="margin:10px 0;"><input id="retourSearch" placeholder="Numéro de vente" style="padding:8px;width:200px;"> <button id="retourFind" class="btn">Chercher</button></div>
                <div id="retourResult"></div>
                <button onclick="Ventes.load()" style="margin-top:15px;">← Retour</button>
            </div>
        `;

        document.getElementById('retourFind').addEventListener('click', async () => {
            const num = document.getElementById('retourSearch').value.trim();
            if (!num) return Utils.showNotification('Saisir un numéro');
            try {
                Utils.showLoader(true);
                const ventes = await this.request(`/?search=${encodeURIComponent(num)}`);
                const v = ventes && ventes.length ? ventes[0] : null;
                if (!v) return document.getElementById('retourResult').innerHTML = '<p>Aucune vente trouvée</p>';
                document.getElementById('retourResult').innerHTML = `<p>Vente trouvée: ${v.numero_ticket || v.id} - ${Utils.formatCurrency(v.montant_total)} <button onclick="Ventes.createAvoir(${v.id})">Créer un avoir</button></p>`;
            } catch (e) {
                Utils.showError(e.message);
            } finally { Utils.showLoader(false); }
        });
    },

    async createAvoir(venteId) {
        if (!confirm('Créer un avoir pour cette vente ?')) return;
        try {
            Utils.showLoader(true);
            // API may not exist; try POST /{id}/avoir or fallback
            await this.request(`/${venteId}/avoir`, { method: 'POST' }).catch(() => this.request(`/`, { method: 'POST', body: JSON.stringify({ type: 'avoir', vente_id: venteId }) }));
            Utils.showNotification('Avoir créé (ou simulé)');
            this.showRetoursAvoirs();
        } catch (e) { Utils.showError(e.message); } finally { Utils.showLoader(false); }
    },

    // Factures listing and generation
    async showFactures() {
        const container = document.getElementById('content-area');
        container.innerHTML = `<div class="page-container"><h1>Factures</h1><div id="facturesList">Chargement...</div><button onclick="Ventes.load()" style="margin-top:15px;">← Retour</button></div>`;
        try {
            Utils.showLoader(true);
            const factures = await this.request('/factures').catch(() => []);
            const html = (factures && factures.length) ? factures.map(f => `<div>${f.numero} - ${Utils.formatCurrency(f.montant)} <button onclick="window.open('${f.url}', '_blank')">Télécharger</button></div>`).join('') : '<p>Aucune facture</p>';
            document.getElementById('facturesList').innerHTML = html;
        } catch (e) { Utils.showError(e.message); } finally { Utils.showLoader(false); }
    },

    // Quick new invoice (simple form)
    showNouvelleFacture() {
        const container = document.getElementById('content-area');
        container.innerHTML = `
            <div class="page-container">
                <h1>Nouvelle Facture</h1>
                <p>Formulaire rapide pour créer une facture</p>
                <input id="factClient" placeholder="Client" style="padding:8px;width:300px;"><br><br>
                <textarea id="factDesc" placeholder="Description des lignes" style="width:100%;height:100px;padding:8px;"></textarea><br>
                <input id="factAmount" type="number" placeholder="Montant" style="padding:8px;width:200px;"><br><br>
                <button id="factCreateBtn" class="btn btn-success">Créer</button>
                <button onclick="Ventes.load()">← Retour</button>
            </div>
        `;

        document.getElementById('factCreateBtn').addEventListener('click', async () => {
            const client = document.getElementById('factClient').value.trim();
            const desc = document.getElementById('factDesc').value.trim();
            const amount = parseFloat(document.getElementById('factAmount').value) || 0;
            if (!client || !amount) return Utils.showNotification('Client et montant requis');
            try {
                Utils.showLoader(true);
                const payload = { client_nom: client, description: desc, montant_total: amount, is_facture: true };
                const created = await this.request('/', { method: 'POST', body: JSON.stringify(payload) });
                Utils.showNotification('Facture créée');
                if (created && created.id) this.viewDetails(created.id);
            } catch (e) { Utils.showError(e.message); } finally { Utils.showLoader(false); }
        });
    },

    // Show sales history
    showHistorique() {
        const container = document.getElementById('content-area');

        let html = `
            <div class="page-container">
                <h1>Historique des Ventes</h1>

                <div class="filters-section">
                    <input type="text" id="searchInput" placeholder="Chercher..." style="padding: 8px; width: 200px;">
                    <select id="statusFilter" style="padding: 8px; margin-left: 10px;">
                        <option value="">Tous les statuts</option>
                        <option value="en_cours">En cours</option>
                        <option value="validee">Validée</option>
                        <option value="annulee">Annulée</option>
                    </select>
                    <button onclick="Ventes.load()" style="padding: 8px 15px; margin-left: 10px;">Retour</button>
                </div>

                <table class="ventes-table">
                    <thead>
                        <tr>
                            <th>Numéro</th>
                            <th>Client</th>
                            <th>Montant</th>
                            <th>Statut</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="ventesBody">
                        <tr><td colspan="6">Chargement...</td></tr>
                    </tbody>
                </table>
            </div>

            <style>
                .page-container {
                    padding: 20px;
                    max-width: 1200px;
                    margin: 0 auto;
                }

                .filters-section {
                    margin: 20px 0;
                    padding: 15px;
                    background: #f5f5f5;
                    border-radius: 4px;
                }
            </style>
        `;

        container.innerHTML = html;

        // Load all ventes
        this.request('/').then(ventes => {
            this.renderVentesTable(ventes);

            // Setup filters
            document.getElementById('searchInput').addEventListener('input', () => this.applyFilters());
            document.getElementById('statusFilter').addEventListener('change', () => this.applyFilters());
        }).catch(error => {
            Utils.showError('Erreur: ' + error.message);
        });
    },

    renderVentesTable(ventes) {
        const body = document.getElementById('ventesBody');

        if (!ventes || ventes.length === 0) {
            body.innerHTML = '<tr><td colspan="6">Aucune vente trouvée</td></tr>';
            return;
        }

        let html = '';
        ventes.forEach(vente => {
            html += `
                <tr>
                    <td>${vente.numero_ticket || vente.id}</td>
                    <td>${vente.client_nom || 'Comptoir'}</td>
                    <td>${Utils.formatCurrency(vente.montant_total)}</td>
                    <td><span class="badge ${this.getStatutBadgeClass(vente.statut)}">${this.getStatutLabel(vente.statut)}</span></td>
                    <td>${Utils.formatDate(vente.created_at)}</td>
                    <td>
                        <button class="btn-small" onclick="Ventes.viewDetails(${vente.id})">Détails</button>
                        <button class="btn-small" onclick="Ventes.printVente(${vente.id})">Imprimer</button>
                        <button class="btn-small" onclick="Ventes.duplicateVente(${vente.id})">Dupliquer</button>
                    </td>
                </tr>
            `;
        });

        body.innerHTML = html;
    },

    applyFilters() {
        const search = document.getElementById('searchInput').value.toLowerCase();
        const status = document.getElementById('statusFilter').value;
        const rows = document.querySelectorAll('#ventesBody tr');

        rows.forEach(row => {
            const numero = row.cells[0].textContent.toLowerCase();
            const client = row.cells[1].textContent.toLowerCase();
            const rowStatus = row.cells[3].textContent;

            let show = true;
            if (search && !numero.includes(search) && !client.includes(search)) {
                show = false;
            }
            if (status && !rowStatus.toLowerCase().includes(status.toLowerCase())) {
                show = false;
            }

            row.style.display = show ? '' : 'none';
        });
    },

    // Show details of a vente
    async viewDetails(venteId) {
        try {
            Utils.showLoader(true);
            const vente = await this.request(`/${venteId}`);
            const lignes = await this.request(`/${venteId}/lignes`);

            this.currentVente = vente;
            this.currentLignes = lignes || [];

            const container = document.getElementById('content-area');

            let html = `
                <div class="details-container">
                    <button onclick="Ventes.load()" style="margin: 10px 0;">← Retour</button>

                    <div class="details-header">
                        <h1>${vente.numero_ticket || 'Vente #' + vente.id}</h1>
                        <span class="badge ${this.getStatutBadgeClass(vente.statut)}">${this.getStatutLabel(vente.statut)}</span>
                    </div>

                    <div class="details-info">
                        <div class="info-card">
                            <h3>Informations</h3>
                            <p><strong>Client:</strong> ${vente.client_nom || 'Comptoir'}</p>
                            <p><strong>Date:</strong> ${Utils.formatDate(vente.created_at)}</p>
                            <p><strong>Mode de paiement:</strong> ${vente.mode_paiement || 'Non spécifié'}</p>
                        </div>

                        <div class="info-card">
                            <h3>Montants</h3>
                            <p><strong>Sous-total HT:</strong> ${Utils.formatCurrency(vente.sous_total || 0)}</p>
                            <p><strong>Montant TVA:</strong> ${Utils.formatCurrency(vente.montant_tva || 0)}</p>
                            <p><strong>Total TTC:</strong> ${Utils.formatCurrency(vente.montant_total || 0)}</p>
                            <p><strong>Montant payé:</strong> ${Utils.formatCurrency(vente.montant_paye || 0)}</p>
                        </div>
                    </div>

                    <h2>Articles</h2>
                    <table class="ventes-table">
                        <thead>
                            <tr>
                                <th>Article</th>
                                <th>Quantité</th>
                                <th>Prix Unit.</th>
                                <th>Montant HT</th>
                                <th>TVA</th>
                                <th>Montant TTC</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
            `;

            if (lignes && lignes.length > 0) {
                lignes.forEach(ligne => {
                    html += `
                        <tr>
                            <td>${ligne.description || 'Article'}</td>
                            <td>${ligne.quantite}</td>
                            <td>${Utils.formatCurrency(ligne.prix_unitaire_ht)}</td>
                            <td>${Utils.formatCurrency(ligne.montant_ht)}</td>
                            <td>${ligne.taux_tva}%</td>
                            <td>${Utils.formatCurrency(ligne.montant_ttc)}</td>
                            <td>
                                <button class="btn-small" onclick="Ventes.editLigne(${vente.id}, ${ligne.id})">Éditer</button>
                                <button class="btn-small" onclick="Ventes.deleteLigne(${vente.id}, ${ligne.id})">Supprimer</button>
                            </td>
                        </tr>
                    `;
                });
            } else {
                html += '<tr><td colspan="7">Aucun article</td></tr>';
            }

            html += `
                        </tbody>
                    </table>

                    <div class="action-buttons">
                        <button onclick="Ventes.validateVente(${vente.id})" class="btn btn-success">Valider</button>
                        <button onclick="Ventes.cancelVente(${vente.id})" class="btn btn-danger">Annuler</button>
                        <button onclick="Ventes.printVente(${vente.id})" class="btn btn-info">Imprimer</button>
                        <button onclick="Ventes.duplicateVente(${vente.id})" class="btn btn-secondary">Dupliquer</button>
                    </div>
                </div>

                <style>
                    .details-container {
                        padding: 20px;
                        max-width: 1200px;
                        margin: 0 auto;
                    }

                    .details-header {
                        display: flex;
                        justify-content: space-between;
                        align-items: center;
                        margin: 20px 0;
                    }

                    .details-info {
                        display: grid;
                        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
                        gap: 15px;
                        margin: 20px 0;
                    }

                    .info-card {
                        background: white;
                        padding: 15px;
                        border-radius: 4px;
                        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
                    }

                    .info-card h3 {
                        margin-top: 0;
                        color: #333;
                    }

                    .info-card p {
                        margin: 8px 0;
                    }

                    .action-buttons {
                        margin-top: 20px;
                        text-align: right;
                    }

                    .btn {
                        padding: 8px 15px;
                        margin: 0 5px;
                        cursor: pointer;
                        border: none;
                        border-radius: 4px;
                        font-size: 14px;
                    }

                    .btn-success {
                        background: #28a745;
                        color: white;
                    }

                    .btn-danger {
                        background: #dc3545;
                        color: white;
                    }

                    .btn-info {
                        background: #17a2b8;
                        color: white;
                    }

                    .btn-secondary {
                        background: #6c757d;
                        color: white;
                    }
                </style>
            `;

            container.innerHTML = html;
        } catch (error) {
            Utils.showError('Erreur: ' + error.message);
        } finally {
            Utils.showLoader(false);
        }
    },

    // Validate a vente
    async validateVente(venteId) {
        if (!confirm('Valider cette vente ?')) return;

        try {
            Utils.showLoader(true);
            await this.request(`/${venteId}/valider`, { method: 'POST' });
            Utils.showNotification('Vente validée avec succès');
            this.viewDetails(venteId);
        } catch (error) {
            Utils.showError('Erreur: ' + error.message);
        } finally {
            Utils.showLoader(false);
        }
    },

    // Cancel a vente
    async cancelVente(venteId) {
        if (!confirm('Annuler cette vente ? Cette action est irréversible.')) return;

        try {
            Utils.showLoader(true);
            await this.request(`/${venteId}/annuler`, { method: 'POST' });
            Utils.showNotification('Vente annulée');
            this.load();
        } catch (error) {
            Utils.showError('Erreur: ' + error.message);
        } finally {
            Utils.showLoader(false);
        }
    },

    // Print a vente
    async printVente(venteId) {
        try {
            const data = await this.request(`/${venteId}/print`);
            if (data.print_url) {
                window.open(data.print_url, '_blank');
            } else {
                Utils.showNotification('Préparation de l\'impression...');
                // Fallback: basic print
                window.print();
            }
        } catch (error) {
            Utils.showError('Erreur: ' + error.message);
        }
    },

    // Duplicate a vente
    async duplicateVente(venteId) {
        if (!confirm('Dupliquer cette vente ?')) return;

        try {
            Utils.showLoader(true);
            const newVente = await this.request(`/${venteId}/duplicate`, { method: 'POST' });
            Utils.showNotification('Vente dupliquée');
            this.viewDetails(newVente.id);
        } catch (error) {
            Utils.showError('Erreur: ' + error.message);
        } finally {
            Utils.showLoader(false);
        }
    },

    // Delete a ligne
    async deleteLigne(venteId, ligneId) {
        if (!confirm('Supprimer cet article ?')) return;

        try {
            Utils.showLoader(true);
            await this.request(`/${venteId}/lignes/${ligneId}`, { method: 'DELETE' });
            Utils.showNotification('Article supprimé');
            this.viewDetails(venteId);
        } catch (error) {
            Utils.showError('Erreur: ' + error.message);
        } finally {
            Utils.showLoader(false);
        }
    },

    // Edit a ligne (placeholder)
    editLigne(venteId, ligneId) {
        Utils.showNotification('Édition d\'article - À implémenter');
    },

    // Show new vente form (placeholder)
    showNouvelleVente() {
        const container = document.getElementById('content-area');
        container.innerHTML = `
            <div class="page-container">
                <h1>Nouvelle Vente</h1>
                <p>Créer une nouvelle vente - À implémenter</p>
                <button onclick="Ventes.load()">Retour</button>
            </div>
        `;
    },

    // Show statistics (placeholder)
    showStatistiques() {
        const container = document.getElementById('content-area');
        container.innerHTML = `
            <div class="page-container">
                <h1>Statistiques</h1>
                <p>Statistiques des ventes - À implémenter</p>
                <button onclick="Ventes.load()">Retour</button>
            </div>
        `;
    },

    // Show print dialog (placeholder)
    showPrintDialog() {
        Utils.showNotification('Sélectionner une vente pour imprimer');
        this.showHistorique();
    },

    // Utility methods
    getStatutBadgeClass(statut) {
        const classes = {
            'en_cours': 'badge-en_cours',
            'validee': 'badge-validee',
            'annulee': 'badge-annulee'
        };
        return classes[statut] || 'badge-en_cours';
    },

    getStatutLabel(statut) {
        const labels = {
            'en_cours': 'En cours',
            'validee': 'Validée',
            'annulea': 'Annulée',
            'terminee': 'Terminée',
            'payee': 'Payée'
        };
        return labels[statut] || statut;
    }
};

// Note: Ventes is not auto-initialized on page load to avoid conflicts with the main Dashboard.
