<?php
/**
 * French strings of the display levels module: keys missing here fall back
 * to English.
 */

// Module and menu
$lang['ModuleName'] = 'Niveaux d’affichage';
$lang['MenuTitle'] = 'Affichage : {$a}';
$lang['MenuSteps'] = 'Étape par étape…';
$lang['MenuPage'] = 'À propos des niveaux…';
$lang['MenuUpdate'] = 'Mise à jour module';
$lang['UpdateTitle'] = 'Niveaux d’affichage — Mise à jour';
$lang['BackToPage'] = 'Retour aux niveaux';

// Levels
$lang['Level_Novice'] = 'Novice';
$lang['Level_Intermediate'] = 'Intermédiaire';
$lang['Level_Expert'] = 'Expert';
$lang['About_Novice'] = 'Uniquement l’indispensable pour le déroulement d’une compétition, de sa création aux résultats.';
$lang['About_Intermediate'] = 'L’indispensable et les fonctions les plus courantes : tirage au sort des cibles, badges, récompenses, speaker, écrans TV…';
$lang['About_Expert'] = 'Tout le menu de ianseo, comme sans ce module.';
$lang['ScopeBrowser'] = 'Ce niveau est gardé par ce navigateur : chaque poste a le sien, même quand plusieurs travaillent en même temps.';
$lang['ScopeBrowserDefault'] = 'Vous n’avez pas encore choisi : ce niveau est celui par défaut. Votre choix sera gardé par ce navigateur, sans rien changer pour les autres postes.';
$lang['ScopeAccount'] = 'Ce niveau est lié à votre compte : vous le retrouvez sur n’importe quel ordinateur.';
$lang['ScopeDefault'] = 'Vous n’avez pas encore choisi : ce niveau est celui par défaut. Votre choix sera lié à votre compte, sur n’importe quel ordinateur.';
$lang['ScopeAdmin'] = 'Seul l’administrateur de cet ianseo peut le changer.';
$lang['ScopeRights'] = 'Seul le menu change : les droits d’accès et les données restent les mêmes.';
$lang['DefaultTitle'] = 'Niveau par défaut';
$lang['DefaultText'] = 'Pour ceux qui n’ont pas choisi leur niveau.';

// Settings of the levels
$lang['MenuSettings'] = 'Personnaliser les niveaux…';
$lang['SetTitle'] = 'Personnaliser les niveaux';
$lang['SetLead'] = 'Pour chaque page, choisissez le premier niveau qui l’a dans son menu. Une page réglée sur Novice est montrée à tous ; une page réglée sur Expert n’apparaît que dans le menu complet.';
$lang['SetNotes'] = 'S’applique à tous les utilisateurs de cet ianseo. Expert montre toujours tout le menu de ianseo. Pour un novice, les phases finales apparaissent quand la compétition en a, et une entrée qui attend l’organisateur n’est jamais masquée.';
$lang['SetDefault'] = '(d’origine : {$a})';
$lang['SetChanged'] = 'Modifiées : {$a}';
$lang['SetNational'] = 'Règles nationales';
$lang['SetOthers'] = 'Pages des autres modules';
$lang['SetOthersText'] = 'Montrées à tous les niveaux, sauf si vous en décidez autrement.';
$lang['SetOthersOpen'] = 'Montrées à tous les niveaux, sauf si vous en décidez autrement. Ouvrez une compétition pour voir aussi les pages qui n’existent que dans une compétition.';
$lang['SetAbsent'] = 'Modifiées, mais absentes du menu actuel';
$lang['SetSave'] = 'Enregistrer';
$lang['SetReset'] = 'Revenir aux niveaux d’origine';
$lang['SetSaved'] = 'Enregistré.';

// Steps
$lang['StepsTitle'] = 'La compétition, étape par étape';
$lang['NoCompetition'] = 'Ouvrez une compétition pour voir ses étapes ici.';
$lang['State_todo'] = 'À faire';
$lang['State_doing'] = 'En cours';
$lang['State_done'] = 'Fait';
$lang['CheckDone'] = 'Fait';
$lang['CheckNoDuel'] = 'Sans duel';
$lang['Step_Prepare'] = 'Préparer la compétition';
$lang['StepText_Prepare'] = 'Nom, dates et lieu, images, départs avec leur nombre de cibles, arbitres, programme.';
$lang['Step_Entries'] = 'Inscrire les archers';
$lang['StepText_Entries'] = 'Mettre d’abord à jour la liste des licenciés, puis ajouter les archers un par un ou depuis une liste.';
$lang['Step_Targets'] = 'Placer les archers sur les cibles';
$lang['StepText_Targets'] = 'Donner à chaque archer un départ et une cible, puis imprimer les listes à afficher.';
$lang['Step_Scorecards'] = 'Préparer la marque';
$lang['StepText_Scorecards'] = 'Imprimer les feuilles de marque et, si l’on marque au téléphone, les codes à scanner.';
$lang['Step_Duels'] = 'Préparer les duels (optionnel)';
$lang['StepText_Duels'] = 'Donner aux duels leurs cibles et leurs horaires. S’il n’y en a pas, cocher la case.';
$lang['Step_Qualification'] = 'Qualifications';
$lang['StepText_Qualification'] = 'Saisir les scores, les contrôler, imprimer les résultats.';
$lang['Step_Eliminations'] = 'Éliminatoires';
$lang['StepText_Eliminations'] = 'Valider les archers retenus, attribuer les cibles, saisir les scores.';
$lang['Step_Robin'] = 'Poules (round robin)';
$lang['StepText_Robin'] = 'Valider le classement, former les groupes, imprimer les feuilles de marque, saisir les matchs.';
$lang['Step_Finals'] = 'Phases finales';
$lang['StepText_Finals'] = 'Valider d’abord le classement des qualifications et ses barrages : c’est ce qui ouvre les duels. Imprimer ensuite les feuilles de marque et saisir les résultats.';
$lang['Step_Publish'] = 'Publier et sauvegarder';
$lang['StepText_Publish'] = 'Envoyer les résultats sur ianseo.net et à la fédération, et garder une copie de la compétition.';

// Figures of a step
$lang['FactSessions'] = 'Départs : {$a}';
$lang['FactSessionsEmpty'] = 'Départs sans cible : {$a}';
$lang['FactStaff'] = 'Arbitres et officiels : {$a}';
$lang['FactArchers'] = 'Archers : {$a}';
$lang['FactPlaced'] = 'Archers placés : {$a}';
$lang['FactDuels'] = 'Épreuves avec cibles et horaires : {$a}';
$lang['FactNoFinals'] = 'Aucune épreuve n’a de phases finales.';
$lang['FactScored'] = 'Archers avec un score : {$a}';
$lang['FactMatches'] = 'Matchs joués : {$a}';
$lang['FactShootOffs'] = 'Classements à valider : {$a}';
$lang['FactFinals'] = 'Finales jouées : {$a}';

// Entries left out of the menu
$lang['HiddenTitle'] = 'Ce que ce niveau retire du menu';
$lang['HiddenText'] = 'Ces pages fonctionnent toujours : ouvrez-les d’ici, ou changez de niveau pour les retrouver dans le menu.';
