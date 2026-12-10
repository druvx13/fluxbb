<?php

// Language definitions used in help.php

$lang_help = array(

'Help'					=>	'Aide',
'produces'				=>	'produit',

'BBCode'				=>	'BBCode',
'BBCode info 1'			=>	'BBCode est une collection de balises de formatage utilisées pour modifier l\'apparence du texte dans ce forum. Le BBCode est basé sur le même principe que le HTML et est très similaire à celui-ci. Vous trouverez ci-dessous une liste de tous les BBCodes disponibles et des instructions sur la façon de les utiliser.',
'BBCode info 2'			=>	'Les administrateurs ont la possibilité d\'activer ou de désactiver le BBCode. Vous pouvez savoir si le BBCode est activé ou désactivé chaque fois que vous publiez un message ou modifiez votre signature.',

'Text style'			=>	'Style de texte',
'Text style info'		=>	'Les balises suivantes modifient l\'apparence du texte:',
'Bold text'				=>	'Gras',
'Underlined text'		=>	'Souligné',
'Italic text'			=>	'Italique',
'Strike-through text'	=>	'Barré',
'Red text'				=>	'Texte rouge',
'Blue text'				=>	'Texte bleu',
'Heading text'			=>	'Texte d\'en-tête',
'Deleted text'			=>	'Texte supprimé',
'Inserted text'			=>	'Texte inséré',
'Emphasised text'		=>	'Texte mis en évidence',
'Superscript text'		=>	'exposant',
'Subscript text'		=>	'indice',
'Marked text'			=>	'Texte surligné',
'Keyboard text'			=>	'Ctrl+C',
'Monospaced text'		=>	'Texte à espacement fixe',
'Yellow background'		=>	'Fond jaune',
'Large text'			=>	'Grand texte',
'Sample abbreviation'	=>	'HTML',
'HTML full'				=>	'HyperText Markup Language',
'Sample font text'		=>	'Texte en Courier New',

'Links and images'		=>	'Liens et images',
'Links info'			=>	'Vous pouvez créer des liens vers d\'autres documents ou vers des adresses e-mail à l\'aide des balises suivantes:',
'This help page'		=>	'Ceci est la page d\'aide',
'My email address'		=>	'Mon adresse e-mail',
'Images info'			=>	'Si vous souhaitez afficher une image, vous pouvez utiliser la balise img. Le texte apparaissant après le signe "=" dans la balise d\'ouverture est utilisé pour l\'attribut alt et doit être inclus dans la mesure du possible.',
'Images float info'		=>	'Avec imgl et imgr, l\'image flotte à gauche ou à droite du texte (le texte s\'écoule autour d\'elle):',
'Left floated image'	=>	'image à gauche',
'Flowed text'			=>	'Le texte s\'écoule autour de cette image.',
'FluxBB bbcode test'	=>	'Test du bbcode FluxBB',

'Test topic'			=>	'Sujet de test',
'Test post'				=>	'Message de test',
'Test forum'			=>	'Forum de test',
'Test user'				=>	'Utilisateur de test',

'Quotes'				=>	'Citations',
'Quotes info'			=>	'Si vous voulez citer quelqu\'un, vous devez utiliser la balise quote.',
'Quotes info 2'			=>	'Si vous ne souhaitez citer personne en particulier, vous pouvez utiliser la balise quote sans spécifier de nom.',
'Quote text'			=>	'C\'est le texte que je veux citer.',
'produces quote box'	=>	'produit une boîte de citation comme celle-ci:',
'quote note'			=>	'Remarque : Si un nom d\'utilisateur contient les caractères [ ou ], vous pouvez le placer entre guillemets.',

'Spoilers'				=>	'Texte masqué',
'Spoiler info'			=>	'Si vous voulez cacher une partie de votre message aux lecteurs pressés (spoiler, surprise, réponse à une question), placez-la entre les balises spoiler. Le lecteur doit cliquer sur le bloc masqué pour le révéler :',
'Spoiler text'			=>	'Ce texte est masqué tant que le lecteur ne clique pas dessus.',
'Hidden text'			=>	'Texte masqué',
'Spoiler titled info'	=>	'Vous pouvez donner votre propre titre au bloc masqué avec spoiler=titre.',

'Code'					=>	'Code',
'Code info'				=>	'Lors de l\'affichage du code source, vous devez vous assurer que vous utilisez la balise de code. Le texte affiché avec la balise de code utilisera une police à espacement fixe et ne sera pas affecté par d\'autres balises.',
'Code text'				=>	'Ceci est un code.',
'produces code box'		=>	'produit une boîte de code comme celle-ci:',
'Code highlighting'		=>	'Coloration du code, détection du langage et bouton de copie',
'Code highlighting info'	=>	'Chaque boîte de code est automatiquement colorée par la bibliothèque highlight.js incluse : le langage est détecté automatiquement à partir du code lui-même, le nom du langage détecté est affiché dans le coin supérieur gauche de la boîte, et le bouton en haut à droite copie le code dans le presse-papiers. Si vous voulez fixer le langage au lieu de la détection automatique, ajoutez-le à la balise d\'ouverture — [code=php] pour PHP, [code=js] pour JavaScript, [code=python] pour Python, etc. :',
'Code highlighting info 2'	=>	'Le nom du langage ne peut contenir que des lettres, des chiffres et les caractères + # . _ -. Un nom inconnu revient simplement à la détection automatique.',
'Sample php code'		=>	'<?php echo \'Bonjour, le monde !\'; ?>',
'Sample php code text'	=>	'produit une boîte de code PHP colorée :',

'Lists'					=>	'Listes',
'List info'				=>	'Pour créer une liste, vous pouvez utiliser la balise list. Vous pouvez créer 3 types de listes à l\'aide de la balise list.',
'List text 1'			=>	'Exemple d\'élément de liste 1.',
'List text 2'			=>	'Exemple d\'élément de liste 2.',
'List text 3'			=>	'Exemple d\'élément de liste 3.',
'produces list'			=>	'produit une liste à puces.',
'produces decimal list'	=>	'produit une liste numérotée.',
'produces alpha list'	=>	'produit une liste étiquetée par ordre alphabétique.',

'Tables'				=>	'Tableaux',
'Tables info'			=>	'Vous pouvez construire des tableaux simples avec table, tr, th et td. La balise table ouvre le tableau, tr ouvre une ligne, th marque une cellule d\'en-tête (en gras, sur fond gris) et td une cellule normale. Les balises de formatage courantes peuvent être utilisées dans les cellules, et les tableaux peuvent être imbriqués :',
'Tables example'		=>	'[table][tr][th]Année[/th][th]Résultat[/th][/tr][tr][td]2024[/td][td]Victoire[/td][/tr][tr][td]2025[/td][td][b]Victoire[/b][/td][/tr][/table]',
'produces table'		=>	'produit un tableau comme celui-ci (seules les bordures sont automatiques) :',
'Table header 1'		=>	'Année',
'Table header 2'		=>	'Résultat',
'Table cell win'		=>	'Victoire',

'Media'					=>	'Médias (vidéo, audio, YouTube)',
'Media info'			=>	'Vous pouvez intégrer des fichiers médias. video et audio prennent une URL de fichier directe (vidéo mp4/webm, audio mp3/ogg), youtube prend un ID de vidéo YouTube ou un lien YouTube complet. L\'intégration utilise le domaine respectueux de la vie privée youtube-nocookie.com.',
'Sample video text'		=>	'produit un lecteur vidéo :',
'Sample audio text'		=>	'produit un lecteur audio :',
'Sample youtube text'	=>	'produit une vidéo YouTube intégrée :',

'Headings and alignment'	=>	'Titres et alignement',
'Alignment info'		=>	'h crée un sous-titre de section et hr une ligne de séparation horizontale. Des paragraphes entiers peuvent être alignés avec les balises left, center, right et justify :',
'Separator text'		=>	'Texte avant et après la ligne.',

'Nested tags'			=>	'Balises imbriquées',
'Nested tags info'		=>	'Le BBCode peut être imbriqué pour créer un formatage plus avancé. Par exemple:',
'Bold, underlined text'	=>	'Texte gras et souligné',

'Smilies'				=>	'Smileys',
'Smilies info'			=>	'Si vous le souhaitez (et s\'il est activé), le forum peut convertir une série de smileys en images représentant ce smiley. Ce forum reconnaît les smileys suivants et les remplace par des images:'

);
