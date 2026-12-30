USE skillswap_procedural_db;

-- Comptes fictifs du projet procédural. Importer une seule fois après schema.sql.
SET @hash_demo = '$2y$12$4Umg0rCJwMswRw/l.SwHvuQV01coP0eWmGzd61QH2RvAOMANUBGC.';

INSERT INTO utilisateurs (id, nom,email,mot_de_passe,role) VALUES
(1, 'Samira El Amrani','samira@example.org',@hash_demo,'membre'),
(2, 'Ali Idrissi','ali@example.org',@hash_demo,'membre'),
(3, 'Nora Tazi','nora@example.org',@hash_demo,'membre'),
(4, 'Mehdi Alaoui','mehdi@example.org',@hash_demo,'membre'),
(5, 'Sara Amrani','sara@example.org',@hash_demo,'admin');

INSERT INTO competences (id, nom,domaine) VALUES
(1, 'Mécanique vélo','Bricolage'),(2, 'Entretien','Bricolage'),
(3, 'Photographie','Art'),(4, 'Retouche','Art'),(5, 'Boulangerie','Cuisine'),
(6, 'HTML','Numérique'),(7, 'CSS','Numérique'),(8, 'Jardinage','Nature'),
(9, 'Anglais','Langues'),(10, 'Yoga','Sport');

INSERT INTO ateliers (id, titre,description,date_atelier,lieu,nombre_places,prix,niveau,animateur_id) VALUES
(1, 'Réparer son vélo','Changez une chambre à air.',NOW()+INTERVAL 1 DAY,'Maison de quartier',8,0,'debutant',1),
(2, 'Initiation à la photographie','Découvrez le cadrage.',NOW()+INTERVAL 2 DAY,'Parc central',10,40,'debutant',2),
(3, 'Pains maison','Préparez votre levain.',NOW()+INTERVAL 3 DAY,'Cuisine collective',6,25,'intermediaire',3),
(4, 'Créer son premier site web','Créez une page personnelle.',NOW()+INTERVAL 4 DAY,'Médiathèque',12,0,'debutant',4),
(5, 'Jardinage en ville','Cultivez des herbes sur le balcon.',NOW()+INTERVAL 5 DAY,'Jardin partagé',10,15,'debutant',1),
(6, 'Conversation en anglais','Pratiquez un dialogue au restaurant.',NOW()+INTERVAL 6 DAY,'Bibliothèque',8,0,'intermediaire',3),
(7, 'Portrait en extérieur','Travaillez la lumière naturelle.',NOW()+INTERVAL 7 DAY,'Parc central',6,30,'avance',2),
(8, 'Réglage des freins','Apprenez à régler les câbles.',NOW()+INTERVAL 8 DAY,'Garage associatif',5,10,'intermediaire',1),
(9, 'Portfolio en ligne','Présentez vos photos sur le web.',NOW()+INTERVAL 9 DAY,'Médiathèque',8,20,'avance',4),
(10, 'Retouche photo','Ajustez les couleurs.',NOW()+INTERVAL 10 DAY,'Studio',6,35,'intermediaire',2),
(11, 'Mise en page web','Utilisez les grilles CSS.',NOW()+INTERVAL 11 DAY,'Médiathèque',10,0,'intermediaire',4),
(12, 'Entretenir sa chaîne','Nettoyez et lubrifiez la transmission.',NOW()+INTERVAL 12 DAY,'Garage associatif',8,0,'debutant',1);

INSERT INTO atelier_competence VALUES
(1,1),(1,2),(2,3),(3,5),(4,6),(4,7),(5,8),(6,9),(7,3),(8,1),
(9,6),(9,7),(9,3),(10,3),(10,4),(11,7),(12,1),(12,2);
