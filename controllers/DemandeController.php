<?php

/**
 * Fichier     : controllers/DemandeController.php
 * Description : Contrôleur de gestion des demandes (création, mise à jour, annulation, pièces jointes, notifications).
 * Auteurs     : Rajae Elkamili , Houda Riad
 * Projet      : Gestion des besoins
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Demande.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/TypeBesoin.php';
require_once __DIR__ . '/../controllers/AuthController.php';
require_once __DIR__ . '/../models/Notification.php';

class DemandeController
{
    /**
     * Crée une nouvelle demande à partir d'un formulaire POST.
     * - Valide les champs obligatoires.
     * - Enregistre la demande et les fichiers.
     * - Notifie le validateur.
     */
    public static function create()
    {
        AuthController::requireLogin();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Tableau pour accumuler les messages d'erreur
            $errors = [];

            // Récupération et nettoyage des champs du formulaire
            $titre         = trim($_POST['titre'] ?? '');
            $typeBesoinId  = $_POST['type_besoin_id'] ?? '';
            $description   = trim($_POST['description'] ?? '');
            $urgence       = $_POST['urgence'] ?? 'moyenne';
            $dateSouhaitee = $_POST['date_souhaitee'] ?? null;
            $budgetEstime  = $_POST['budget_estime'] ?? null;
            $justification = trim($_POST['justification'] ?? '');

            // Validations des champs obligatoires
            if (empty($titre)) {
                $errors[] = "Le titre est obligatoire";
            }
            if (empty($typeBesoinId)) {
                $errors[] = "Le type de besoin est obligatoire";
            }
            if (empty($description)) {
                $errors[] = "La description est obligatoire";
            }
            if (empty($justification)) {
                $errors[] = "La justification est obligatoire";
            }

            // Si erreurs, on renvoie l'utilisateur vers le formulaire avec un message
            if (!empty($errors)) {
                $_SESSION['error'] = implode('<br>', $errors);
                header('Location: ../../views/demandeur/nouvelle-demande.php');
                exit;
            }

            // Instanciation et remplissage de l'objet Demande
            $demande                 = new Demande();
            $demande->userId         = $_SESSION['user_id'];
            $demande->typeBesoinId   = $typeBesoinId;
            $demande->titre          = $titre;
            $demande->description    = $description;
            $demande->urgence        = $urgence;
            $demande->dateSouhaitee  = $dateSouhaitee ?: null;
            $demande->budgetEstime   = $budgetEstime ?: null;
            $demande->justification  = $justification;

            // Sauvegarde de la demande
            if ($demande->create()) {
                // Gestion éventuelle des fichiers joints
                if (isset($_FILES['fichiers']) && $_FILES['fichiers']['error'][0] != UPLOAD_ERR_NO_FILE) {
                    self::uploadFichiers($demande->id, $_FILES['fichiers']);
                }

                // Création d'une notification pour le validateur
                self::notifierValidateur($demande->id);

                $_SESSION['success'] = "Demande Numéro :" . $demande->id . "créée avec succès !";
                header('Location: ../../views/demandeur/mes-demandes.php');
                exit;
            } else {
                $_SESSION['error'] = "Erreur lors de la création de la demande";
                header('Location: ../../views/demandeur/nouvelle-demande.php');
                exit;
            }
        }
    }

    /**
     * Met à jour une demande existante, si l'utilisateur est autorisé.
     */
    public static function update()
    {
        AuthController::requireLogin();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $demandeId = $_POST['demande_id'] ?? 0;

            // Récupération de la demande ciblée
            $demande = Demande::getById($demandeId);

            // Vérification de la propriété de la demande
            if (!$demande || $demande->userId != $_SESSION['user_id']) {
                $_SESSION['error'] = "Demande introuvable";
                header('Location: ../../views/demandeur/mes-demandes.php');
                exit;
            }

            // Vérifie si la demande est encore modifiable
            if (!$demande->peutEtreModifiee()) {
                $_SESSION['error'] = "Cette demande ne peut plus être modifiée";
                header('Location: ../../views/demandeur/mes-demandes.php');
                exit;
            }

            // Mise à jour des champs depuis le formulaire
            $demande->titre         = trim($_POST['titre']);
            $demande->description   = trim($_POST['description']);
            $demande->justification = trim($_POST['justification']);
            $demande->typeBesoinId  = $_POST['type_besoin_id'];
            $demande->urgence       = $_POST['urgence'];
            $demande->dateSouhaitee = $_POST['date_souhaitee'] ?: null;
            $demande->budgetEstime  = $_POST['budget_estime'] ?: null;

            // Sauvegarde de la mise à jour
            if ($demande->update()) {
                $_SESSION['success'] = "Demande modifiée avec succès";
            } else {
                $_SESSION['error'] = "Erreur lors de la modification";
            }

            header('Location: ../../views/demandeur/detail-demande.php?id=' . $demandeId);
            exit;
        }
    }

    /**
     * Annule une demande du demandeur connecté, si elle est encore annulable.
     */
    public static function cancel()
    {
        AuthController::requireLogin();

        $demandeId = $_GET['id'] ?? 0;
        $demande   = Demande::getById($demandeId);

        // Vérifie que la demande existe et appartient bien à l'utilisateur
        if (!$demande || $demande->userId != $_SESSION['user_id']) {
            $_SESSION['error'] = "Demande introuvable";
            header('Location: ../../views/demandeur/mes-demandes.php');
            exit;
        }

        // Vérifie si la demande peut encore être modifiée / annulée
        if ($demande->peutEtreModifiee()) {
            $demande->changerStatut('annulee', 'Annulée par le demandeur');
            $_SESSION['success'] = "Demande annulée";
        } else {
            $_SESSION['error'] = "Cette demande ne peut plus être annulée";
        }

        header('Location: ../../views/demandeur/mes-demandes.php');
        exit;
    }

    /**
     * Gère l'upload des fichiers joints pour une demande donnée.
     *
     * @param int   $demandeId ID de la demande.
     * @param array $files     Tableau $_FILES['fichiers'].
     */
    private static function uploadFichiers($demandeId, $files)
    {
        $uploadDir = __DIR__ . '/../public/uploads/demandes/';

        // Crée le dossier de destination si nécessaire
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $totalFiles = count($files['name']);

        // Parcours de tous les fichiers envoyés
        for ($i = 0; $i < $totalFiles; $i++) {
            if ($files['error'][$i] == UPLOAD_ERR_OK) {
                $fileName = $files['name'][$i];
                $fileTmp  = $files['tmp_name'][$i];
                $fileSize = $files['size'][$i];
                $fileType = $files['type'][$i];

                // Vérification de la taille (max 5MB)
                if ($fileSize > 5 * 1024 * 1024) {
                    continue;
                }

                // Génération d'un nom unique pour éviter les collisions
                $extension  = pathinfo($fileName, PATHINFO_EXTENSION);
                $uniqueName = uniqid() . '_' . time() . '.' . $extension;
                $destination = $uploadDir . $uniqueName;

                // Déplacement du fichier vers le dossier public/uploads
                if (move_uploaded_file($fileTmp, $destination)) {
                    // Enregistrement de la pièce jointe en base de données
                    $db  = Database::getInstance();
                    $sql = "INSERT INTO pieces_jointes (demande_id, nom_fichier, nom_original, type_mime, taille, chemin, uploaded_by)
                            VALUES (?, ?, ?, ?, ?, ?, ?)";

                    $db->execute($sql, [
                        $demandeId,
                        $uniqueName,
                        $fileName,
                        $fileType,
                        $fileSize,
                        'public/uploads/demandes/' . $uniqueName,
                        $_SESSION['user_id']
                    ]);
                }
            }
        }
    }

    /**
     * Crée une notification pour le validateur (chef) associé à l'utilisateur courant.
     *
     * @param int $demandeId
     */
    private static function notifierValidateur($demandeId)
    {
        $currentUser = AuthController::getCurrentUser();

        // Si l'utilisateur a un chef défini
        if ($currentUser->chefId) {
            // Appel de la méthode statique de Notification pour créer l'entrée
            Notification::create(
                $currentUser->chefId,                                 // user_id (Le Chef)
                $demandeId,                                           // demande_id
                'nouvelle_demande',                                   // type
                'Nouvelle demande à valider',                         // titre
                $currentUser->getFullName() . " a soumis une demande.", // message
                "traiter-demande.php?id=" . $demandeId               // url (page de traitement pour le chef)
            );
        }
    }
}

// Router pour orienter les actions selon le paramètre ?action=...
if (isset($_GET['action'])) {
    switch ($_GET['action']) {
        case 'create':
            DemandeController::create();
            break;
        case 'update':
            DemandeController::update();
            break;
        case 'cancel':
            DemandeController::cancel();
            break;
        default:
            $_SESSION['error'] = "Action non reconnue";
            header('Location: ' . BASE_URL);
            exit;
    }
}
