BEGIN;

-- Comptes fictifs du projet procédural.
INSERT INTO utilisateurs (id, nom,email,mot_de_passe,role) VALUES
(1, 'Samira El Amrani','samira@example.org','$2y$12$4Umg0rCJwMswRw/l.SwHvuQV01coP0eWmGzd61QH2RvAOMANUBGC.','membre'),
(2, 'Ali Idrissi','ali@example.org','$2y$12$4Umg0rCJwMswRw/l.SwHvuQV01coP0eWmGzd61QH2RvAOMANUBGC.','membre'),
(3, 'Nora Tazi','nora@example.org','$2y$12$4Umg0rCJwMswRw/l.SwHvuQV01coP0eWmGzd61QH2RvAOMANUBGC.','membre'),
(4, 'Mehdi Alaoui','mehdi@example.org','$2y$12$4Umg0rCJwMswRw/l.SwHvuQV01coP0eWmGzd61QH2RvAOMANUBGC.','membre'),
(5, 'Sara Amrani','sara@example.org','$2y$12$4Umg0rCJwMswRw/l.SwHvuQV01coP0eWmGzd61QH2RvAOMANUBGC.','admin');

INSERT INTO competences (id, nom,domaine) VALUES
(1, 'Mécanique vélo','Bricolage'),(2, 'Entretien','Bricolage'),
(3, 'Photographie','Art'),(4, 'Retouche','Art'),(5, 'Boulangerie','Cuisine'),
(6, 'HTML','Numérique'),(7, 'CSS','Numérique'),(8, 'Jardinage','Nature'),
(9, 'Anglais','Langues'),(10, 'Yoga','Sport');

INSERT INTO ateliers (id, titre,description,date_atelier,lieu,nombre_places,prix,niveau,animateur_id) VALUES
(1, 'Réparer son vélo','Changez une chambre à air.',CURRENT_TIMESTAMP + INTERVAL '1 day','Maison de quartier',8,0,'debutant',1),
(2, 'Initiation à la photographie','Découvrez le cadrage.',CURRENT_TIMESTAMP + INTERVAL '2 day','Parc central',10,40,'debutant',2),
(3, 'Pains maison','Préparez votre levain.',CURRENT_TIMESTAMP + INTERVAL '3 day','Cuisine collective',6,25,'intermediaire',3),
(4, 'Créer son premier site web','Créez une page personnelle.',CURRENT_TIMESTAMP + INTERVAL '4 day','Médiathèque',12,0,'debutant',4),
(5, 'Jardinage en ville','Cultivez des herbes sur le balcon.',CURRENT_TIMESTAMP + INTERVAL '5 day','Jardin partagé',10,15,'debutant',1),
(6, 'Conversation en anglais','Pratiquez un dialogue au restaurant.',CURRENT_TIMESTAMP + INTERVAL '6 day','Bibliothèque',8,0,'intermediaire',3),
(7, 'Portrait en extérieur','Travaillez la lumière naturelle.',CURRENT_TIMESTAMP + INTERVAL '7 day','Parc central',6,30,'avance',2),
(8, 'Réglage des freins','Apprenez à régler les câbles.',CURRENT_TIMESTAMP + INTERVAL '8 day','Garage associatif',5,10,'intermediaire',1),
(9, 'Portfolio en ligne','Présentez vos photos sur le web.',CURRENT_TIMESTAMP + INTERVAL '9 day','Médiathèque',8,20,'avance',4),
(10, 'Retouche photo','Ajustez les couleurs.',CURRENT_TIMESTAMP + INTERVAL '10 day','Studio',6,35,'intermediaire',2),
(11, 'Mise en page web','Utilisez les grilles CSS.',CURRENT_TIMESTAMP + INTERVAL '11 day','Médiathèque',10,0,'intermediaire',4),
(12, 'Entretenir sa chaîne','Nettoyez et lubrifiez la transmission.',CURRENT_TIMESTAMP + INTERVAL '12 day','Garage associatif',8,0,'debutant',1);

INSERT INTO atelier_competence VALUES
(1,1),(1,2),(2,3),(3,5),(4,6),(4,7),(5,8),(6,9),(7,3),(8,1),
(9,6),(9,7),(9,3),(10,3),(10,4),(11,7),(12,1),(12,2);

-- Les identifiants explicites du jeu de test ne font pas avancer les séquences.
ALTER TABLE utilisateurs ALTER COLUMN id RESTART WITH 6;
ALTER TABLE competences ALTER COLUMN id RESTART WITH 11;
ALTER TABLE ateliers ALTER COLUMN id RESTART WITH 13;

COMMIT;
