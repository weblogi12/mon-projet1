# Workflow Facturation - Architecture Complète

## 📊 Vue d'ensemble du flux

```
FRONTEND (Navigateur)
    ↓
public/index.html (charge les scripts JS)
    ├── dashbord.js (navigation + navigation de page)
    ├── ventes.js (actions Ventes + lien "Nouvelle facture")
    └── facture.js (gestion complète des factures)
    ↓
API REST Backend
    ↓
src/Controller/Api/FactureController.php (endpoints API)
    ↓
src/Entity/Facture.php (model données)
    ↓
src/Repository/FactureRepository.php (requêtes DB)
    ↓
Database (factures table)
```

---

## 🎯 Étape 1: NAVIGATION & AFFICHAGE INITIAL

### 1.1 Fichier: `public/index.html`
```
Charge dans <head>:
- Bootstrap 5 CSS
- Chart.js
- dashbord.css

Charge dans <body> à la fin:
- dashbord.js (première execution)
- ventes.js
- facture.js
```

**Rôle:** Point d'entrée. Crée la structure HTML et charge tous les JS.

### 1.2 Fichier: `public/js/dashbord.js`
```javascript
// DOMContentLoaded → initialise la navigation
Dashboard.load()  // par défaut

// Au clic sur nav-invoices (Factures)
Navigation.navigate('invoices')
  → Factures.load()  // ← appelle facture.js
```

**Rôle:** Gère la navigation entre sections. Lie le click sur "Factures" à l'appel de `Factures.load()`.

---

## 📋 Étape 2: AFFICHAGE DE LA LISTE DES FACTURES

### 2.1 Fichier: `public/js/facture.js` - Fonction `load()`
```javascript
async load() {
    container.innerHTML = Utils.showLoader()
    
    this.factures = await this.request('/')  // GET /api/factures
    this.renderList()
}
```

### 2.2 API Backend: `src/Controller/Api/FactureController.php`
```php
#[Route('/api/factures', name: 'factures_index', methods: ['GET'])]
public function index(FactureRepository $repo): JsonResponse {
    try {
        $factures = $repo->findAll();
        return $this->json(['success' => true, 'data' => $factures]);
    } catch (\Exception $e) {
        return $this->json(['success' => false, 'error' => $e->getMessage()]);
    }
}
```

### 2.3 Entity: `src/Entity/Facture.php`
```php
class Facture {
    private ?int $id;
    private string $numeroFacture;
    private int $clientId;
    private float $montantTotal;
    private float $montantPaye;      // NEW
    private float $montantRestant;   // Calculé
    private string $statut;
    private ?string $notes;          // Contient les lignes en JSON
}
```

### 2.4 Repository: `src/Repository/FactureRepository.php`
```php
public function findAll(): array {
    return $this->createQueryBuilder('f')
        ->orderBy('f.dateFacture', 'DESC')
        ->getQuery()
        ->getResult();
}
```

**Flux:** Frontend → `GET /api/factures` → Controller → Repository → DB → Entity JSON → Frontend

---

## ➕ Étape 3: CRÉATION D'UNE NOUVELLE FACTURE

### 3.1 Déclenchement - Fichier: `public/js/ventes.js`
```javascript
handleAction('nouvelle') {
    if (typeof Factures !== 'undefined' && Factures.showCreateForm) {
        Factures.showCreateForm()  // ← ouvre le formulaire enrichi
    }
}
```

**Alternative directe:** Clic sur sidebar "Factures" → bouton "➕ Nouvelle facture"

### 3.2 Formulaire - Fichier: `public/js/facture.js`
```javascript
showCreateForm() {
    // Affiche le formulaire HTML
    // Charge les produits: GET /api/products
    // Initialise: this._lines = []
}
```

### 3.3 Ajout de lignes - Même fichier
```javascript
addLine() {
    // Récupère le produit du select
    // Ajoute à this._lines[]
    this.renderLines()  // réaffiche le tableau
    this.updateTotals() // recalcule totaux
}

removeLine(index) {
    this._lines.splice(index, 1)
    this.renderLines()
    this.updateTotals()
}

updateTotals() {
    // Calcule sousTotal, TVA, total
    // Met à jour les spans HTML
}
```

### 3.4 Soumission - Même fichier
```javascript
async create() {
    // Récupère tous les inputs du formulaire
    // Construit payload:
    payload = {
        client_id,
        numero_facture,
        date_facture,
        date_echeance,
        sous_total,
        montant_tva,
        montant_total,
        montant_paye: 0,
        statut,
        mode_paiement,
        lignes: this._lines  // Array de lignes
    }
    
    // Envoie POST /api/factures
    await this.request('/', {
        method: 'POST',
        body: JSON.stringify(payload)
    })
}
```

### 3.5 Backend - Fichier: `src/Controller/Api/FactureController.php`
```php
#[Route('/api/factures', name: 'factures_create', methods: ['POST'])]
public function create(Request $request, FactureRepository $repo): JsonResponse {
    try {
        $data = json_decode($request->getContent(), true);
        
        $facture = new Facture();
        $facture->setNumeroFacture($data['numero_facture']);
        $facture->setClientId($data['client_id']);
        $facture->setMontantTotal($data['montant_total']);
        $facture->setMontantPaye($data['montant_paye'] ?? 0);
        $facture->setMontantRestant($data['montant_total'] - ($data['montant_paye'] ?? 0));
        $facture->setStatut($data['statut'] ?? 'brouillon');
        
        // Stocke les lignes + mode paiement en JSON dans notes
        $facture->setNotes(json_encode([
            'lignes' => $data['lignes'],
            'mode_paiement' => $data['mode_paiement']
        ]));
        
        $em->persist($facture);
        $em->flush();
        
        return $this->json(['success' => true, 'data' => $facture]);
    } catch (\Exception $e) {
        return $this->json(['success' => false, 'error' => $e->getMessage()]);
    }
}
```

### 3.6 Entity - Fichier: `src/Entity/Facture.php`
```php
class Facture {
    // Getters/Setters pour les nouveaux champs:
    public function getMontantPaye(): ?float { return $this->montantPaye; }
    public function setMontantPaye(float $montant): self { ... }
    
    public function getNotes(): ?string { return $this->notes; }
    public function setNotes(?string $notes): self { ... }
    
    public function setMontantRestant(float $restant): self { ... }
}
```

**Flux:** 
1. User remplit formulaire + ajoute lignes
2. Click "Créer" → `Factures.create()`
3. POST /api/factures → FactureController::create()
4. Crée Facture entity + sauvegarde en DB
5. Retourne JSON succès
6. Frontend: `Factures.load()` pour rafraîchir la liste

---

## 💳 Étape 4: PAIEMENT D'UNE FACTURE

### 4.1 Frontend - Fichier: `public/js/facture.js`
```javascript
async markAsPaid(id) {
    const montant = parseFloat(prompt('Montant payé:', '0'))
    
    // Envoie PUT /api/factures/{id}/payer
    const resp = await this.request(`/${id}/payer`, {
        method: 'PUT',
        body: JSON.stringify({ montant })
    })
    
    this.view(id)  // Rafraîchit la vue détail
}
```

### 4.2 Backend - Fichier: `src/Controller/Api/FactureController.php`
```php
#[Route('/api/factures/{id}/payer', name: 'factures_payer', methods: ['PUT'])]
public function payer(int $id, Request $request, FactureRepository $repo): JsonResponse {
    try {
        $data = json_decode($request->getContent(), true);
        $montant = $data['montant'] ?? 0;
        
        $facture = $repo->find($id);
        if (!$facture) {
            return $this->json(['success' => false, 'error' => 'Facture non trouvée']);
        }
        
        $newMontantPaye = $facture->getMontantPaye() + $montant;
        $facture->setMontantPaye($newMontantPaye);
        
        // Si totalement payée → statut = 'payee'
        if ($newMontantPaye >= $facture->getMontantTotal()) {
            $facture->setStatut('payee');
        }
        
        $facture->setMontantRestant($facture->getMontantTotal() - $newMontantPaye);
        
        $em->flush();
        
        return $this->json(['success' => true, 'data' => $facture]);
    } catch (\Exception $e) {
        return $this->json(['success' => false, 'error' => $e->getMessage()]);
    }
}
```

**Flux:** Click "Marquer payée" → saisir montant → PUT /api/factures/{id}/payer → Met à jour montantPaye + statut → Affiche succès

---

## 📱 Étape 5: AFFICHAGE DU DÉTAIL

### 5.1 Frontend - Fichier: `public/js/facture.js`
```javascript
async view(id) {
    this.currentFacture = await this.request('/' + id)  // GET /api/factures/{id}
    
    // Affiche:
    // - Numéro, Client
    // - Dates
    // - Montants (HT, TVA, Total, Payé, Restant)
    // - Boutons: Imprimer, Marquer payée, etc.
}
```

### 5.2 Backend - Fichier: `src/Controller/Api/FactureController.php`
```php
#[Route('/api/factures/{id}', name: 'factures_show', methods: ['GET'])]
public function show(int $id, FactureRepository $repo): JsonResponse {
    $facture = $repo->find($id);
    return $this->json($facture ? ['success' => true, 'data' => $facture] : ['success' => false]);
}
```

---

## 🔗 RÉSUMÉ DES FICHIERS & LEURS RESPONSABILITÉS

### Frontend (JavaScript)

| Fichier | Fonctions clés | Responsabilité |
|---------|---|---|
| `dashbord.js` | `Navigation.navigate()` | Routage/Navigation entre sections |
| `ventes.js` | `handleAction('nouvelle')` | Lien Ventes → Factures |
| `facture.js` | `load(), showCreateForm(), create(), view(), markAsPaid()` | Gestion complète des factures (CRUD + Paiement) |

### Backend (Symfony/PHP)

| Fichier | Routes | Responsabilité |
|---------|--------|---|
| `FactureController.php` | GET/POST /api/factures, GET /api/factures/{id}, PUT /api/factures/{id}/payer | Endpoints API pour factures |
| `Facture.php` | Entity | Model de données + getters/setters |
| `FactureRepository.php` | findAll(), find() | Requêtes DB |

### Base de données

| Table | Champs principaux |
|-------|---|
| `factures` | id, numero_facture, client_id, montant_total, montant_paye, montant_restant, statut, notes (JSON), date_facture, date_echeance |

### HTML/Templates

| Fichier | Contient |
|---------|---------|
| `index.html` | Structure HTML + chargement des scripts JS |

---

## 🔄 FLUX COMPLET D'UNE TRANSACTION

```
1. USER ACCÈS LA PAGE
   index.html (charge scripts)
   → dashbord.js initialise
   → Dashboard.load() par défaut

2. USER CLIQUE "FACTURES" DANS SIDEBAR
   dashbord.js nav-invoices click
   → Navigation.navigate('invoices')
   → Factures.load()
   → GET /api/factures
   → Affiche liste

3. USER CLIQUE "➕ NOUVELLE FACTURE"
   ventes.js handleAction('nouvelle')
   → Factures.showCreateForm()
   → Affiche formulaire vide
   → Charge GET /api/products

4. USER AJOUTE DES LIGNES
   Click "Ajouter"
   → Factures.addLine()
   → Ajoute à this._lines[]
   → renderLines() réaffiche tableau
   → updateTotals() recalcule

5. USER CLICK "CRÉER"
   Factures.create()
   → Construit payload avec lignes
   → POST /api/factures
   → FactureController::create()
   → Crée Facture entity en DB
   → Retourne JSON succès
   → Factures.load() rafraîchit liste

6. USER CLIQUE SUR UNE FACTURE
   Click dans tableau
   → Factures.view(id)
   → GET /api/factures/{id}
   → Affiche détails + boutons

7. USER CLIQUE "MARQUER PAYÉE"
   Factures.markAsPaid(id)
   → Prompt montant
   → PUT /api/factures/{id}/payer
   → FactureController::payer()
   → Mise à jour montantPaye + statut
   → Affiche succès
   → Factures.view(id) rafraîchit détails
```

---

## 🛠️ CHECKLIST POUR TOUT LIER

- [x] `index.html` charge `facture.js`
- [x] `dashbord.js` navigate vers `Factures.load()`
- [x] `ventes.js` appelle `Factures.showCreateForm()`
- [x] `FactureController.php` définit les routes API
- [x] `Facture.php` entity a tous les champs + getters/setters
- [x] `facture.js` utilise les endpoints API
- [x] Frontend envoie montant_paye + lignes JSON
- [x] Backend sauvegarde lignes en JSON dans `notes`
- [x] Paiement met à jour montant_paye + statut
- [x] Totaux calculés correctement frontend + backend

---

## 🚀 POUR TESTER LOCALEMENT

```bash
# Démarrer le serveur
cd public
php -S 127.0.0.1:8000

# Dans le navigateur
http://127.0.0.1:8000

# Ouvrir Console (F12) et tester:
Factures.load()                           # Charge la liste
Factures.showCreateForm()                 # Affiche le formulaire

# Créer une facture test:
# 1. Client ID: 1
# 2. Ajouter une ligne (produit, quantité)
# 3. Click Créer
# 4. Vérifier en DB: SELECT * FROM factures WHERE numero_facture LIKE 'FAC-%';
```

---

## 📝 NOTES IMPORTANTES

1. **Lignes de facture** : Stockées en JSON dans le champ `notes` (pas de table relationnelle)
2. **Mode paiement** : Aussi stocké en JSON dans `notes` avec les lignes
3. **Montant restant** : Calculé = total - payé (backend + affichage frontend)
4. **Statut** : Passe automatiquement à 'payee' quand montant_paye >= montant_total
5. **TVA** : Calculée 100% côté frontend, envoyée au backend pour sauvegarde
6. **Totaux** : Validés et sauvegardés en DB (pas recalculés backend)
