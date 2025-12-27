// Factures Management Application
const FACTURES_API_BASE = '/api/factures';

const Factures = {
    currentFacture: null,
    factures: [],

    /* ============================
       API REQUEST HELPER
    ============================ */
    async request(endpoint, options = {}) {
        const url = FACTURES_API_BASE + endpoint;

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
                const error = await response.json().catch(() => ({ message: 'Erreur HTTP ' + response.status }));
                throw new Error(error.message || 'Erreur API');
            }
            return await response.json();
        } catch (error) {
            console.error('Factures API error:', error);
            throw error;
        }
    },

    /* ============================
       LOAD LIST
    ============================ */
    async load() {
        const container = document.getElementById('content-area');
        container.innerHTML = Utils.showLoader();

        try {
            this.factures = await this.request('/');
            this.renderList();
        } catch (e) {
            container.innerHTML = Utils.showError(e.message);
        }
    },

    /* ============================
       RENDER LIST
    ============================ */
    renderList() {
        const container = document.getElementById('content-area');

        let html = `
            <div class="page-container">
                <h1>Factures</h1>

                <button class="btn btn-success" onclick="Factures.showCreateForm()">➕ Nouvelle facture</button>

                <table class="ventes-table" style="margin-top:15px;">
                    <thead>
                        <tr>
                            <th>N°</th>
                            <th>Client</th>
                            <th>Total</th>
                            <th>Payé</th>
                            <th>Restant</th>
                            <th>Statut</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
        `;

        if (this.factures.length === 0) {
            html += `<tr><td colspan="8">Aucune facture</td></tr>`;
        } else {
            this.factures.forEach(f => {
                html += `
                    <tr>
                        <td>${f.numero_facture}</td>
                        <td>${f.client_nom || '—'}</td>
                        <td>${Utils.formatCurrency(f.montant_total)}</td>
                        <td>${Utils.formatCurrency(f.montant_paye)}</td>
                        <td>${Utils.formatCurrency(f.montant_restant)}</td>
                        <td><span class="badge ${this.getStatutClass(f.statut)}">${this.getStatutLabel(f.statut)}</span></td>
                        <td>${Utils.formatDate(f.date_facture)}</td>
                        <td>
                            <button class="btn-small" onclick="Factures.view(${f.id})">Voir</button>
                            <button class="btn-small" onclick="Factures.print(${f.id})">PDF</button>
                        </td>
                    </tr>
                `;
            });
        }

        html += `
                    </tbody>
                </table>

                <button onclick="Ventes.load()" style="margin-top:15px;">← Retour</button>
            </div>
        `;

        container.innerHTML = html;
    },

    /* ============================
       VIEW FACTURE
    ============================ */
    async view(id) {
        const container = document.getElementById('content-area');
        container.innerHTML = Utils.showLoader();

        try {
            this.currentFacture = await this.request('/' + id);
            const f = this.currentFacture;

            container.innerHTML = `
                <div class="details-container">
                    <button onclick="Factures.load()">← Retour</button>

                    <h1>Facture ${f.numero_facture}</h1>
                    <span class="badge ${this.getStatutClass(f.statut)}">${this.getStatutLabel(f.statut)}</span>

                    <div class="details-info">
                        <div class="info-card">
                            <h3>Client</h3>
                            <p>${f.client_nom || ''}</p>
                        </div>

                        <div class="info-card">
                            <h3>Dates</h3>
                            <p>Facture : ${Utils.formatDate(f.date_facture)}</p>
                            <p>Échéance : ${Utils.formatDate(f.date_echeance)}</p>
                        </div>

                        <div class="info-card">
                            <h3>Montants</h3>
                            <p>HT : ${Utils.formatCurrency(f.sous_total)}</p>
                            <p>TVA : ${Utils.formatCurrency(f.montant_tva)}</p>
                            <p>Total : ${Utils.formatCurrency(f.montant_total)}</p>
                            <p>Payé : ${Utils.formatCurrency(f.montant_paye)}</p>
                            <p>Restant : ${Utils.formatCurrency(f.montant_restant)}</p>
                        </div>
                    </div>

                    <div class="action-buttons">
                        <button class="btn btn-info" onclick="Factures.print(${f.id})">Imprimer</button>
                        <button class="btn btn-success" onclick="Factures.markAsPaid(${f.id})">Marquer payée</button>
                    </div>
                </div>
            `;
        } catch (e) {
            container.innerHTML = Utils.showError(e.message);
        }
    },

    /* ============================
       CREATE FACTURE
    ============================ */
    showCreateForm() {
        const container = document.getElementById('content-area');
        console.log('🟢 Factures.showCreateForm() appelée');

        container.innerHTML = `
            <div style="padding: 30px; max-width: 1200px; margin: 0 auto;">
                <h1 style="margin-bottom: 30px;">Nouvelle Facture</h1>

                <!-- Client & Dates -->
                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px; margin-bottom: 30px;">
                    <div>
                        <label style="display: block; font-weight: bold; margin-bottom: 8px;">Client ID</label>
                        <input id="factClient" placeholder="Client ID" class="form-control">
                    </div>
                    <div>
                        <label style="display: block; font-weight: bold; margin-bottom: 8px;">Date facture</label>
                        <input id="factDate" type="date" class="form-control" value="${new Date().toISOString().slice(0,10)}">
                    </div>
                    <div>
                        <label style="display: block; font-weight: bold; margin-bottom: 8px;">Date échéance</label>
                        <input id="factEcheance" type="date" class="form-control" value="${new Date(new Date().setDate(new Date().getDate()+30)).toISOString().slice(0,10)}">
                    </div>
                </div>

                <hr style="margin: 30px 0;">

                <!-- Produits / Lignes -->
                <h3 style="margin: 20px 0;">Lignes de facture</h3>
                <div style="display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; align-items: flex-end;">
                    <div style="flex: 1; min-width: 250px;">
                        <label style="display: block; font-weight: bold; margin-bottom: 8px;">Produit</label>
                        <select id="productSelect" class="form-control" style="width: 100%; padding: 8px;">
                            <option value="">-- Sélectionner un produit --</option>
                        </select>
                    </div>
                    <div style="width: 120px;">
                        <label style="display: block; font-weight: bold; margin-bottom: 8px;">Quantité</label>
                        <input id="productQty" type="number" min="1" value="1" class="form-control" style="padding: 8px;">
                    </div>
                    <button id="addLineBtn" class="btn btn-primary" style="padding: 10px 20px;">Ajouter</button>
                </div>

                <!-- Lignes table -->
                <div id="linesContainer" style="margin-bottom: 20px; border: 1px solid #ddd; border-radius: 4px; overflow: hidden;"></div>

                <hr style="margin: 30px 0;">

                <!-- TVA, Mode paiement, Statut -->
                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px; margin-bottom: 30px;">
                    <div>
                        <label style="display: block; font-weight: bold; margin-bottom: 8px;">TVA (%)</label>
                        <input id="tvaRate" type="number" class="form-control" value="18" style="padding: 8px;">
                    </div>
                    <div>
                        <label style="display: block; font-weight: bold; margin-bottom: 8px;">Mode paiement</label>
                        <select id="modePaiement" class="form-control" style="padding: 8px;">
                            <option value="espece">Espèces</option>
                            <option value="carte">Carte</option>
                            <option value="cheque">Chèque</option>
                            <option value="virement">Virement</option>
                        </select>
                    </div>
                    <div>
                        <label style="display: block; font-weight: bold; margin-bottom: 8px;">Statut</label>
                        <select id="statutFact" class="form-control" style="padding: 8px;">
                            <option value="brouillon">Brouillon</option>
                            <option value="validee">Validée</option>
                            <option value="envoyee">Envoyée</option>
                            <option value="payee">Payée</option>
                        </select>
                    </div>
                </div>

                <!-- Totaux -->
                <div style="background: #f5f5f5; padding: 20px; border-radius: 4px; margin-bottom: 30px;">
                    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px;">
                        <div>
                            <div style="color: #666; font-size: 12px; text-transform: uppercase; margin-bottom: 8px;">Sous-total</div>
                            <div style="font-size: 20px; font-weight: bold;" id="subTotal">0,00 FCFA</div>
                        </div>
                        <div>
                            <div style="color: #666; font-size: 12px; text-transform: uppercase; margin-bottom: 8px;">TVA</div>
                            <div style="font-size: 20px; font-weight: bold;" id="tvaAmount">0,00 FCFA</div>
                        </div>
                        <div>
                            <div style="color: #666; font-size: 12px; text-transform: uppercase; margin-bottom: 8px;">TOTAL</div>
                            <div style="font-size: 20px; font-weight: bold; color: #0d6efd;" id="grandTotal">0,00 FCFA</div>
                        </div>
                    </div>
                </div>

                <!-- Boutons -->
                <div style="display: flex; gap: 10px;">
                    <button onclick="Factures.create()" class="btn btn-success" style="padding: 10px 30px;">Créer la facture</button>
                    <button onclick="Factures.load()" class="btn btn-secondary" style="padding: 10px 20px;">Annuler</button>
                </div>
            </div>
        `;

        // Initialize lines storage
        this._lines = [];

        // Load products
        console.log('⚠️  Chargement des produits...');
        (async () => {
            try {
                const resp = await fetch('/api/products?page=1&limit=200');
                const json = await resp.json();
                console.log('📦 Réponse API produits:', json);
                const products = (json && json.data) ? json.data : (Array.isArray(json) ? json : []);
                console.log('✅ Produits chargés:', products.length);

                const select = document.getElementById('productSelect');
                if (!select) {
                    console.error('❌ Select produits introuvable');
                    return;
                }

                select.innerHTML = '<option value="">-- Sélectionner un produit --</option>';
                if (products.length === 0) {
                    const opt = document.createElement('option');
                    opt.value = '';
                    opt.text = '(Aucun produit disponible)';
                    select.appendChild(opt);
                } else {
                    products.forEach(p => {
                        const opt = document.createElement('option');
                        opt.value = JSON.stringify({id: p.id, nom: p.nom, prix: parseFloat(p.prix_ttc || 0), reference: p.reference});
                        opt.text = `${p.reference || ''} - ${p.nom} (${Utils.formatCurrency(p.prix_ttc||0)})`;
                        select.appendChild(opt);
                    });
                }
            } catch (e) {
                console.error('❌ Erreur chargement produits:', e);
                Utils.showNotification('Erreur lors du chargement des produits: ' + e.message, 'error');
            }
        })();

        // Add line button
        const addBtn = document.getElementById('addLineBtn');
        if (addBtn) {
            addBtn.addEventListener('click', (e) => {
                e.preventDefault();
                Factures.addLine();
            });
        }

        this.renderLines();
    },

    async create() {
        const clientId = document.getElementById('factClient').value;
        const dateFact = document.getElementById('factDate').value;
        const dateEcheance = document.getElementById('factEcheance').value;
        const tvaRate = parseFloat(document.getElementById('tvaRate').value) || 0;
        const modePaiement = document.getElementById('modePaiement').value;
        const statut = document.getElementById('statutFact').value;

        if (!clientId) return Utils.showNotification('Client requis');

        // compute totals from lines
        const lignes = this._lines || [];
        let sousTotal = 0;
        lignes.forEach(l => { sousTotal += (l.prix_unitaire * l.quantite); });
        const montantTva = parseFloat((sousTotal * (tvaRate/100)).toFixed(2));
        const montantTotal = parseFloat((sousTotal + montantTva).toFixed(2));

        try {
            Utils.showLoader(true);
            const payload = {
                client_id: clientId,
                numero_facture: 'FAC-' + Date.now(),
                date_facture: dateFact || new Date().toISOString().slice(0,10),
                date_echeance: dateEcheance || new Date(new Date().setDate(new Date().getDate()+30)).toISOString().slice(0,10),
                sous_total: sousTotal,
                montant_tva: montantTva,
                montant_total: montantTotal,
                tva_rate: tvaRate,
                montant_paye: 0,
                statut: statut,
                mode_paiement: modePaiement,
                lignes: lignes
            };

            const resp = await this.request('/', {
                method: 'POST',
                body: JSON.stringify(payload)
            });

            Utils.showNotification(resp && resp.success ? 'Facture créée' : 'Erreur création facture', resp && resp.success ? 'success' : 'error');
            this.load();
        } catch (e) {
            Utils.showError(e.message);
        } finally {
            Utils.showLoader(false);
        }
    },

    /* ============================
       ACTIONS
    ============================ */
    async markAsPaid(id) {
        const montant = parseFloat(prompt('Montant payé :', '0')) || 0;
        if (montant <= 0) return;

        try {
            const resp = await this.request(`/${id}/payer`, { method: 'PUT', body: JSON.stringify({ montant }) });
            Utils.showNotification(resp && resp.success ? 'Paiement enregistré' : 'Erreur paiement', resp && resp.success ? 'success' : 'error');
            this.view(id);
        } catch (e) {
            Utils.showError(e.message);
        }
    },

    async print(id) {
        try {
            const data = await this.request(`/${id}/print`);
            if (data.pdf_url) {
                window.open(data.pdf_url, '_blank');
            }
        } catch (e) {
            Utils.showError(e.message);
        }
    },

    /* ============================
       UTILS
    ============================ */
    getStatutClass(statut) {
        const map = {
            'brouillon': 'badge-en_cours',
            'validee': 'badge-validee',
            'envoyee': 'badge-en_cours',
            'payee': 'badge-validee'
        };
        return map[statut] || 'badge-en_cours';
    },

    getStatutLabel(statut) {
        const labels = {
            'brouillon': 'Brouillon',
            'validee': 'Validée',
            'envoyee': 'Envoyée',
            'payee': 'Payée'
        };
        return labels[statut] || statut;
    }

    // Lines management
    ,addLine() {
        const select = document.getElementById('productSelect');
        const qty = parseInt(document.getElementById('productQty').value, 10) || 1;
        if (!select || !select.value) return;
        const p = JSON.parse(select.value);
        const line = {
            product_id: p.id,
            reference: p.reference,
            nom: p.nom,
            quantite: qty,
            prix_unitaire: p.prix || 0,
            total: parseFloat((p.prix * qty).toFixed(2))
        };
        this._lines = this._lines || [];
        this._lines.push(line);
        this.renderLines();
    }

    ,renderLines() {
        const container = document.getElementById('linesContainer');
        if (!container) return;
        const lines = this._lines || [];
        if (lines.length === 0) {
            container.innerHTML = '<div style="padding: 20px; text-align: center; color: #999;">Aucune ligne ajoutée</div>';
            this.updateTotals();
            return;
        }
        let html = `
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="background: #f5f5f5; border-bottom: 2px solid #ddd;">
                        <th style="padding: 12px; text-align: left; border-right: 1px solid #ddd;">Référence</th>
                        <th style="padding: 12px; text-align: left; border-right: 1px solid #ddd;">Produit</th>
                        <th style="padding: 12px; text-align: center; border-right: 1px solid #ddd; width: 80px;">Quantité</th>
                        <th style="padding: 12px; text-align: right; border-right: 1px solid #ddd; width: 120px;">PU</th>
                        <th style="padding: 12px; text-align: right; border-right: 1px solid #ddd; width: 120px;">Total</th>
                        <th style="padding: 12px; text-align: center; width: 80px;">Action</th>
                    </tr>
                </thead>
                <tbody>
        `;
        lines.forEach((l, idx) => {
            html += `<tr style="border-bottom: 1px solid #eee;">
                <td style="padding: 12px; border-right: 1px solid #ddd;">${l.reference || '—'}</td>
                <td style="padding: 12px; border-right: 1px solid #ddd;">${l.nom}</td>
                <td style="padding: 12px; text-align: center; border-right: 1px solid #ddd;">${l.quantite}</td>
                <td style="padding: 12px; text-align: right; border-right: 1px solid #ddd;">${Utils.formatCurrency(l.prix_unitaire)}</td>
                <td style="padding: 12px; text-align: right; border-right: 1px solid #ddd; font-weight: bold;">${Utils.formatCurrency(l.total)}</td>
                <td style="padding: 12px; text-align: center;"><button class="btn btn-sm btn-danger" onclick="Factures.removeLine(${idx})" style="padding: 4px 12px; font-size: 12px;">Suppr</button></td>
            </tr>`;
        });
        html += '</tbody></table>';
        container.innerHTML = html;
        this.updateTotals();
    }

    ,removeLine(index) {
        this._lines = this._lines || [];
        this._lines.splice(index, 1);
        this.renderLines();
    }

    ,updateTotals() {
        const lines = this._lines || [];
        let sousTotal = 0;
        lines.forEach(l => { sousTotal += (l.prix_unitaire * l.quantite); });
        const tvaRate = parseFloat(document.getElementById('tvaRate')?.value || 0);
        const tvaAmount = parseFloat((sousTotal * (tvaRate/100)).toFixed(2));
        const total = parseFloat((sousTotal + tvaAmount).toFixed(2));

        const subTotalEl = document.getElementById('subTotal');
        const tvAmountEl = document.getElementById('tvaAmount');
        const grandTotalEl = document.getElementById('grandTotal');

        if (subTotalEl) subTotalEl.textContent = Utils.formatCurrency(sousTotal);
        if (tvAmountEl) tvAmountEl.textContent = Utils.formatCurrency(tvaAmount);
        if (grandTotalEl) grandTotalEl.textContent = Utils.formatCurrency(total);
    }
};
