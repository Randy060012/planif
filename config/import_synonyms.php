<?php

/*
|--------------------------------------------------------------------------
| Dictionnaire de l'import des employés
|--------------------------------------------------------------------------
|
| En-têtes et valeurs reconnus, en minuscules, sans accent ni ponctuation.
| Une colonne dont l'en-tête est exactement un de ces textes est proposée ;
| `words` sert ensuite aux en-têtes plus longs (« Tel mobile », « Prénom usuel »).
|
*/

return [
    'fields' => [
        'matricule' => ['matricule', 'mat', 'id', 'identifiant', 'code', 'code employe', 'numero', 'numero employe', 'n', 'no', 'employee id', 'employee number', 'badge', 'ref', 'reference'],
        'last_name' => ['nom', 'nom de famille', 'nom usuel', 'nom employe', 'last name', 'lastname', 'surname', 'family name', 'noms'],
        'first_name' => ['prenom', 'prenoms', 'first name', 'firstname', 'given name'],
        'phone' => ['telephone', 'tel', 'mobile', 'portable', 'gsm', 'whatsapp', 'phone', 'phone number', 'numero de telephone', 'contact', 'cellulaire'],
        'email' => ['email', 'e mail', 'mail', 'courriel', 'adresse mail', 'adresse email', 'adresse e mail'],
        'home_site' => ['site', 'site de rattachement', 'site principal', 'poste', 'lieu', 'lieu de travail', 'agence', 'etablissement', 'magasin', 'location', 'workplace'],
        'contract_type' => ['contrat', 'type de contrat', 'type contrat', 'type', 'nature du contrat', 'contract', 'contract type'],
        'start_date' => ['date de debut', 'date debut', 'debut', 'entree', 'date d entree', 'date entree', 'date d embauche', 'date embauche', 'embauche', 'debut de contrat', 'start date', 'hire date'],
        'end_date' => ['date de fin', 'date fin', 'fin', 'sortie', 'date de sortie', 'date sortie', 'fin de contrat', 'end date'],
        'status' => ['statut', 'etat', 'situation', 'actif', 'status', 'active'],
    ],

    'words' => [
        'matricule' => ['matricule'],
        'first_name' => ['prenom'],
        'phone' => ['telephone', 'tel', 'mobile', 'portable', 'whatsapp', 'phone'],
        'email' => ['email', 'courriel', 'mail'],
        'home_site' => ['site'],
        'contract_type' => ['contrat', 'contract'],
        'start_date' => ['embauche', 'debut', 'entree'],
        'end_date' => ['sortie', 'fin'],
    ],

    'statuses' => [
        'active' => ['actif', 'active', 'actifs', 'en poste', 'en service', 'present', 'oui', 'yes', '1', 'a'],
        'inactive' => ['inactif', 'inactive', 'sorti', 'parti', 'demissionnaire', 'termine', 'non', 'no', '0', 'i'],
    ],
];
