(function () {
  'use strict';

  function normTitle(t) {
    return String(t || '').toLowerCase().replace(/[^a-z0-9]+/g, ' ').trim();
  }

  const QUIZZES = {
    'the lion and the mouse': {
      title: 'The Lion and the Mouse — Quiz',
      questions: [
        {
          prompt: 'Where was the lion sleeping at the beginning of the story?',
          options: ['In the forest', 'On a farm', 'By the ocean', 'Inside a house'],
          correctIndex: 0,
          explanation: 'The lion was asleep in the forest one quiet afternoon.'
        },
        {
          prompt: 'Who accidentally woke the lion up?',
          options: ['A tiny mouse', 'A loud bird', 'A tall giraffe', 'A hungry fox'],
          correctIndex: 0,
          explanation: 'A tiny mouse scurried across the lion’s paw and woke him up.'
        },
        {
          prompt: 'How did the lion feel when he first woke up?',
          options: ['Angry', 'Sleepy and calm', 'Scared', 'Excited'],
          correctIndex: 0,
          explanation: 'The lion opened one eye and let out an angry roar.'
        },
        {
          prompt: 'What did the mouse promise if the lion let him go?',
          options: ['One day I might help you too', 'I will bring you cheese', 'I will never come back', 'I will sing you a song'],
          correctIndex: 0,
          explanation: 'The mouse squeaked, "One day I might help you too."'
        },
        {
          prompt: 'What did the lion do after the mouse asked to be set free?',
          options: ['He laughed and let the mouse go', 'He put the mouse in a cage', 'He chased the mouse away', 'He fell right back asleep'],
          correctIndex: 0,
          explanation: 'The lion laughed at the idea, but he let the little mouse go free.'
        },
        {
          prompt: 'What happened to the lion a few days later?',
          options: ['He got tangled in a hunter’s net', 'He lost his way in the dark', 'He hurt his paw on a rock', 'He fell into a deep river'],
          correctIndex: 0,
          explanation: 'A few days later, the lion got tangled in a hunter’s net.'
        },
        {
          prompt: 'Why could the lion not escape the net by himself?',
          options: ['The ropes only pulled tighter', 'The net was underwater', 'He was too tired to move', 'A gate was locked'],
          correctIndex: 0,
          explanation: 'He roared and roared, but the ropes only pulled tighter.'
        },
        {
          prompt: 'How did the mouse free the lion from the net?',
          options: ['He chewed through the ropes with his sharp teeth', 'He called other lions to pull it', 'He untied a big knot with his tail', 'He waited for the hunter to leave'],
          correctIndex: 0,
          explanation: 'With his sharp little teeth, the mouse chewed through the ropes and set the lion free.'
        },
        {
          prompt: 'How did the mouse feel after helping the lion?',
          options: ['Happy and smiling', 'Angry at the lion', 'Afraid of the net', 'Tired and sad'],
          correctIndex: 0,
          explanation: 'The mouse spoke to the lion with a smile.'
        },
        {
          prompt: 'What is the main lesson of this story?',
          options: ['Even the smallest friend can make the biggest difference', 'Lions should never sleep in the forest', 'Mice are stronger than hunters', 'Never laugh at jokes'],
          correctIndex: 0,
          explanation: 'The mouse reminded the lion that even the smallest friend can make the biggest difference.'
        }
      ]
    },

    'journey to the stars': {
      title: 'Journey to the Stars — Quiz',
      questions: [
        {
          prompt: 'What did Mira look up at every night before bed?',
          options: ['The twinkling stars', 'Passing airplanes', 'Tall trees', 'Fireflies in the yard'],
          correctIndex: 0,
          explanation: 'Every night before bed, Mira looked up at the twinkling stars.'
        },
        {
          prompt: 'What did Mira dream of flying past?',
          options: ['The moon', 'The ocean', 'A rainbow', 'A mountain'],
          correctIndex: 0,
          explanation: 'She dreamed of flying past the moon in her very own rocket ship.'
        },
        {
          prompt: 'What happened to Mira’s toy rocket one night?',
          options: ['It began to glow with a soft blue light', 'It broke into pieces', 'It rolled under her bed', 'It turned into a bicycle'],
          correctIndex: 0,
          explanation: 'One night, her toy rocket began to glow with a soft blue light.'
        },
        {
          prompt: 'How did the rocket leave Mira’s room?',
          options: ['It zoomed straight through her window', 'It rolled down the stairs', 'It went out the front door', 'It dug a tunnel'],
          correctIndex: 0,
          explanation: 'Mira hopped in, and the little rocket zoomed straight through her window.'
        },
        {
          prompt: 'What did the clouds look like as they flew past them?',
          options: ['Cotton candy', 'White pillows', 'Snowballs', 'Fluffy sheep'],
          correctIndex: 0,
          explanation: 'They flew past clouds shaped like cotton candy.'
        },
        {
          prompt: 'What did the stars sparkle like?',
          options: ['Diamonds', 'Gold coins', 'Lanterns', 'Candles'],
          correctIndex: 0,
          explanation: 'They flew past stars that sparkled like diamonds.'
        },
        {
          prompt: 'What did the moon’s ground feel or look like when they landed?',
          options: ['Silver and bumpy', 'Green and grassy', 'Wet and muddy', 'Hot and sandy'],
          correctIndex: 0,
          explanation: 'The rocket landed softly on the moon’s silver, bumpy ground.'
        },
        {
          prompt: 'What did Mira do on the moon?',
          options: ['She bounced in giant leaps and laughed', 'She built a snowman', 'She planted a flower', 'She took a nap'],
          correctIndex: 0,
          explanation: 'Mira bounced in giant leaps, laughing as she floated with each step.'
        },
        {
          prompt: 'When did the rocket carry Mira back home?',
          options: ['Before the sun came up', 'At lunchtime', 'In the middle of the afternoon', 'Three days later'],
          correctIndex: 0,
          explanation: 'Before the sun came up, the rocket carried her gently back home.'
        },
        {
          prompt: 'How did Mira feel when she climbed back into bed?',
          options: ['Smiling and excited for her next journey', 'Scared of the dark', 'Angry that the trip ended', 'Cold and bored'],
          correctIndex: 0,
          explanation: 'Mira climbed into bed, smiling, already dreaming of her next journey to the stars.'
        }
      ]
    },

    'the three little pigs': {
      title: 'The Three Little Pigs — Quiz',
      questions: [
        {
          prompt: 'How many little pigs are in the story?',
          options: ['Three', 'Two', 'Four', 'Five'],
          correctIndex: 0,
          explanation: 'Once there were three little pigs who each built a home.'
        },
        {
          prompt: 'What did the first pig use to build his house?',
          options: ['Straw', 'Bricks', 'Stone', 'Ice'],
          correctIndex: 0,
          explanation: 'The first pig built his house out of straw.'
        },
        {
          prompt: 'Why did the first pig choose straw?',
          options: ['It was quick and easy', 'It was the strongest material', 'It was his favorite color', 'The wolf gave it to him'],
          correctIndex: 0,
          explanation: 'He built his house out of straw because it was quick and easy.'
        },
        {
          prompt: 'What did the second pig use to build his house?',
          options: ['Sticks', 'Straw', 'Bricks', 'Leaves'],
          correctIndex: 0,
          explanation: 'The second pig built his house out of sticks.'
        },
        {
          prompt: 'What did the third pig use to build his house?',
          options: ['Bricks', 'Sticks', 'Paper', 'Mud'],
          correctIndex: 0,
          explanation: 'The third pig worked hard and built his house out of bricks.'
        },
        {
          prompt: 'Who came knocking at the door of the straw house?',
          options: ['A hungry wolf', 'A friendly bear', 'A lost goat', 'A farmer'],
          correctIndex: 0,
          explanation: 'One day, a hungry wolf came knocking at the door.'
        },
        {
          prompt: 'What happened to the straw house when the wolf huffed and puffed?',
          options: ['The wolf blew it down', 'It stayed standing', 'It caught fire', 'It floated away'],
          correctIndex: 0,
          explanation: 'The wolf huffed and puffed and blew the straw house down.'
        },
        {
          prompt: 'Did the stick house keep the wolf out?',
          options: ['No, the wolf blew it down too', 'Yes, it was too strong'],
          correctIndex: 0,
          explanation: 'The wolf blew the stick house down too.'
        },
        {
          prompt: 'What happened when the wolf huffed and puffed at the brick house?',
          options: ['The brick house did not budge', 'The roof blew off', 'The door opened wide', 'The bricks fell down'],
          correctIndex: 0,
          explanation: 'The brick house did not budge.'
        },
        {
          prompt: 'What kept the three little pigs safe in the end?',
          options: ['Hard work', 'Running away fast', 'Hiding in the woods', 'Making a loud noise'],
          correctIndex: 0,
          explanation: 'They were proud that hard work had kept them safe.'
        }
      ]
    },

    'a rainy day surprise': {
      title: 'A Rainy Day Surprise — Quiz',
      questions: [
        {
          prompt: 'Why could the class not go outside for recess?',
          options: ['Dark clouds rolled in and it rained', 'It was too hot outside', 'The playground was being painted', 'It was snowing'],
          correctIndex: 0,
          explanation: 'Dark clouds rolled in just as Ms. Ortiz’s class lined up for recess.'
        },
        {
          prompt: 'What is the teacher’s name in the story?',
          options: ['Ms. Ortiz', 'Mrs. Cruz', 'Mr. Lee', 'Ms. Bell'],
          correctIndex: 0,
          explanation: 'The teacher’s name is Ms. Ortiz.'
        },
        {
          prompt: 'How did the students feel when they first heard "No outside time today"?',
          options: ['Disappointed', 'Excited', 'Sleepy', 'Confused'],
          correctIndex: 0,
          explanation: 'Everyone groaned in disappointment.'
        },
        {
          prompt: 'What did Ms. Ortiz pull out of the closet?',
          options: ['A big box of blankets', 'Board games', 'Paint and brushes', 'Jump ropes'],
          correctIndex: 0,
          explanation: 'Ms. Ortiz smiled and pulled a big box of blankets from the closet.'
        },
        {
          prompt: 'What did Ms. Ortiz suggest building?',
          options: ['An indoor fort', 'A paper airplane', 'A tall tower of books', 'A puppet stage'],
          correctIndex: 0,
          explanation: 'She said, "Let’s build the biggest indoor fort this classroom has ever seen."'
        },
        {
          prompt: 'How did the students make the roof of the fort?',
          options: ['They pushed desks together and draped blankets over them', 'They taped paper to the ceiling', 'They used umbrellas', 'They stacked chairs in a circle'],
          correctIndex: 0,
          explanation: 'They pushed desks together and draped blankets over the tops like a roof.'
        },
        {
          prompt: 'What did the students use for light inside the fort?',
          options: ['Flashlights', 'Candles', 'Lanterns', 'Phone screens'],
          correctIndex: 0,
          explanation: 'They grabbed flashlights and crawled inside.'
        },
        {
          prompt: 'What did the class do inside the fort while rain tapped on the windows?',
          options: ['Read stories by flashlight', 'Took a math test', 'Ate lunch quietly', 'Cleaned their desks'],
          correctIndex: 0,
          explanation: 'The class read stories by flashlight inside their cozy hideout.'
        },
        {
          prompt: 'What game did someone start on the blanket wall?',
          options: ['Shadow puppets', 'Hide and seek', 'Tag', 'Simon Says'],
          correctIndex: 0,
          explanation: 'Someone started a game of shadow puppets on the blanket wall.'
        },
        {
          prompt: 'How did the students feel by the time the rain stopped?',
          options: ['They called it the best rainy day ever', 'They were still sad about recess', 'They wanted to go home early', 'They were bored'],
          correctIndex: 0,
          explanation: '"Best rainy day ever," said one student, and everyone else agreed.'
        }
      ]
    },

    'how butterflies are born': {
      title: 'How Butterflies Are Born — Quiz',
      questions: [
        {
          prompt: 'How does a butterfly’s life begin?',
          options: ['As a tiny egg on a leaf', 'As a small worm underground', 'As a seed in the soil', 'As a baby bird in a nest'],
          correctIndex: 0,
          explanation: 'A butterfly’s life begins as a tiny egg laid on the leaf of a plant.'
        },
        {
          prompt: 'What hatches out of the tiny egg after a few days?',
          options: ['A small caterpillar', 'A full-grown butterfly', 'A beetle', 'A bee'],
          correctIndex: 0,
          explanation: 'After a few days, a small caterpillar hatches.'
        },
        {
          prompt: 'What does the caterpillar do right after hatching?',
          options: ['It starts eating leaves nonstop', 'It goes straight to sleep', 'It flies away', 'It swims in water'],
          correctIndex: 0,
          explanation: 'The caterpillar starts eating leaves nonstop and grows bigger every day.'
        },
        {
          prompt: 'What happens to the caterpillar as it eats and eats?',
          options: ['It grows bigger and bigger every day', 'It shrinks smaller', 'It turns invisible', 'It loses its legs'],
          correctIndex: 0,
          explanation: 'The caterpillar eats leaves nonstop, growing bigger and bigger every day.'
        },
        {
          prompt: 'What hard shell does the caterpillar form when it is big enough?',
          options: ['A chrysalis', 'A seashell', 'A pinecone', 'A spiderweb'],
          correctIndex: 0,
          explanation: 'When it is big enough, the caterpillar forms a hard shell called a chrysalis.'
        },
        {
          prompt: 'How long does the caterpillar’s body change inside the chrysalis?',
          options: ['One to two weeks', 'One hour', 'One year', 'Two months'],
          correctIndex: 0,
          explanation: 'The caterpillar’s body slowly changes shape over one to two weeks.'
        },
        {
          prompt: 'What climbs out when the chrysalis splits open?',
          options: ['A butterfly', 'A larger caterpillar', 'A frog', 'A dragonfly'],
          correctIndex: 0,
          explanation: 'Finally, the chrysalis splits open and a butterfly climbs out.'
        },
        {
          prompt: 'Why does the new butterfly wait patiently before flying?',
          options: ['Its wings are wet and folded', 'It is waiting for night', 'It is too cold outside', 'It has to eat a leaf first'],
          correctIndex: 0,
          explanation: 'At first its wings are wet and folded, so it waits patiently for them to dry.'
        },
        {
          prompt: 'What does the butterfly do once its wings are dry and strong?',
          options: ['It opens them wide and flutters into the air', 'It crawls back into the chrysalis', 'It hides under a rock', 'It goes to sleep for the winter'],
          correctIndex: 0,
          explanation: 'Once its wings are dry and strong, the butterfly opens them wide and flutters into the air.'
        },
        {
          prompt: 'What is this passage mainly about?',
          options: ['The life cycle of a butterfly', 'How to plant a garden', 'Why bees make honey', 'Different colors of leaves'],
          correctIndex: 0,
          explanation: 'The passage explains the step-by-step life cycle of a butterfly.'
        }
      ]
    },

    'the kind knight': {
      title: 'The Kind Knight — Quiz',
      questions: [
        {
          prompt: 'What is the name of the knight in the story?',
          options: ['Sir Cedric', 'Sir Arthur', 'Sir Leo', 'Sir Pip'],
          correctIndex: 0,
          explanation: 'In a faraway kingdom lived a knight named Sir Cedric.'
        },
        {
          prompt: 'What did Sir Cedric carry instead of a sword?',
          options: ['A satchel filled with bread and bandages', 'A wooden shield', 'A magic wand', 'A heavy bow and arrow'],
          correctIndex: 0,
          explanation: 'Instead of a sword, Cedric carried a satchel filled with bread and bandages.'
        },
        {
          prompt: 'How did the other knights react when they saw Cedric had no sword?',
          options: ['They laughed at him', 'They cheered for him', 'They gave him their swords', 'They ran away'],
          correctIndex: 0,
          explanation: 'Other knights laughed and asked how he planned to face dragons without a blade.'
        },
        {
          prompt: 'What did Cedric say he would rather do than make an enemy?',
          options: ['Make a friend', 'Win a prize', 'Hide in a castle', 'Find gold'],
          correctIndex: 0,
          explanation: 'Cedric always replied, "I would rather make a friend than make an enemy."'
        },
        {
          prompt: 'Why did everyone in the village panic one day?',
          options: ['A dragon was circling the village', 'A flood washed away the bridge', 'A storm knocked down trees', 'The king lost his crown'],
          correctIndex: 0,
          explanation: 'One day, a dragon was spotted circling the village, and everyone panicked.'
        },
        {
          prompt: 'What did the other knights do when they saw the dragon?',
          options: ['They sharpened their swords', 'They baked bread', 'They sang a song', 'They went to sleep'],
          correctIndex: 0,
          explanation: 'While other knights sharpened their swords, Cedric walked calmly toward the dragon’s cave.'
        },
        {
          prompt: 'What was wrong with the dragon inside the cave?',
          options: ['A thorn was stuck in its paw', 'It was trapped under a rock', 'It had lost its wings', 'It was stuck in mud'],
          correctIndex: 0,
          explanation: 'Inside, he found the dragon curled up, whimpering with a thorn stuck in its paw.'
        },
        {
          prompt: 'How did Cedric help the dragon?',
          options: ['He pulled the thorn free and wrapped the paw with a bandage', 'He gave the dragon a shiny shield', 'He chased the dragon out of the cave', 'He built a bed of leaves'],
          correctIndex: 0,
          explanation: 'Cedric gently pulled the thorn free and wrapped the paw with a soft bandage.'
        },
        {
          prompt: 'What did the dragon do after Cedric helped it?',
          options: ['It nuzzled Cedric and never bothered the village again', 'It roared and flew away angrily', 'It breathed fire on the cave', 'It chased the other knights'],
          correctIndex: 0,
          explanation: 'The grateful dragon nuzzled Cedric and never bothered the village again.'
        },
        {
          prompt: 'What did the kingdom learn at the end of the story?',
          options: ['Kindness can be the strongest armor of all', 'Swords are the only way to stay safe', 'Dragons are always mean', 'Never walk into a cave'],
          correctIndex: 0,
          explanation: 'The kingdom knew that kindness could be the strongest armor of all.'
        }
      ]
    },

    'our solar system': {
      title: 'Our Solar System — Quiz',
      questions: [
        {
          prompt: 'What is at the center of our solar system?',
          options: ['The sun', 'The moon', 'Jupiter', 'Earth'],
          correctIndex: 0,
          explanation: 'Our solar system is made up of the sun and everything that orbits around it.'
        },
        {
          prompt: 'What kind of object is the sun?',
          options: ['A giant star', 'A cold planet', 'A rocky moon', 'A comet'],
          correctIndex: 0,
          explanation: 'The sun is a giant star that gives us light and warmth every day.'
        },
        {
          prompt: 'Which planet is closest to the sun?',
          options: ['Mercury', 'Mars', 'Saturn', 'Neptune'],
          correctIndex: 0,
          explanation: 'Closest to the sun is Mercury, a small and extremely hot planet.'
        },
        {
          prompt: 'Why is Venus so hot?',
          options: ['It is wrapped in thick clouds that trap heat', 'It is covered in lava lakes', 'It is the largest planet', 'It has rings of fire'],
          correctIndex: 0,
          explanation: 'Venus is wrapped in thick clouds that trap in heat.'
        },
        {
          prompt: 'Which planet is the third from the sun and the only one known to have life?',
          options: ['Earth', 'Mars', 'Venus', 'Mercury'],
          correctIndex: 0,
          explanation: 'Earth is the third planet, and the only one we know that has life.'
        },
        {
          prompt: 'Why is Mars called the red planet?',
          options: ['It is covered in rusty-colored dust', 'It is always on fire', 'Its oceans are red', 'It glows red at night'],
          correctIndex: 0,
          explanation: 'Mars, the red planet, is covered in rusty-colored dust and rocky canyons.'
        },
        {
          prompt: 'Which is the largest planet in our solar system?',
          options: ['Jupiter', 'Saturn', 'Earth', 'Uranus'],
          correctIndex: 0,
          explanation: 'Jupiter is the largest planet, with a giant storm called the Great Red Spot.'
        },
        {
          prompt: 'What is Saturn famous for?',
          options: ['Beautiful rings of ice and rock', 'Being the smallest planet', 'Having thick green clouds', 'Being closest to the sun'],
          correctIndex: 0,
          explanation: 'Saturn is famous for the beautiful rings of ice and rock that circle around it.'
        },
        {
          prompt: 'Which two planets are icy blue and far out at the edge of the solar system?',
          options: ['Uranus and Neptune', 'Mercury and Venus', 'Mars and Jupiter', 'Earth and Saturn'],
          correctIndex: 0,
          explanation: 'Uranus and Neptune are icy blue planets far out at the edge of the solar system.'
        },
        {
          prompt: 'What are the paths called that planets travel along around the sun?',
          options: ['Orbits', 'Rivers', 'Bridges', 'Clouds'],
          correctIndex: 0,
          explanation: 'Together, these planets travel around the sun in paths called orbits.'
        }
      ]
    },

    'the grumpy garden gnome': {
      title: 'The Grumpy Garden Gnome — Quiz',
      questions: [
        {
          prompt: 'What is the name of the gnome in the story?',
          options: ['Pip', 'Sam', 'Cedric', 'Leo'],
          correctIndex: 0,
          explanation: 'In a small garden behind an old cottage lived a gnome named Pip.'
        },
        {
          prompt: 'Where did Pip live?',
          options: ['In a small garden behind an old cottage', 'Inside a hollow tree in the woods', 'Near a busy market', 'On top of a snowy hill'],
          correctIndex: 0,
          explanation: 'Pip lived in a small garden behind an old cottage.'
        },
        {
          prompt: 'What did Pip dislike at the start of the story?',
          options: ['Visitors and noise', 'Rainy days and flowers', 'Bread and water', 'Gardening tools'],
          correctIndex: 0,
          explanation: 'Pip did not like visitors, and he definitely did not like noise.'
        },
        {
          prompt: 'What did Pip do when birds landed near his flower beds?',
          options: ['He grumbled, "Shoo! Go away!"', 'He fed them seeds', 'He sang with them', 'He took pictures of them'],
          correctIndex: 0,
          explanation: '"Shoo! Go away!" he would grumble whenever birds landed near his flower beds.'
        },
        {
          prompt: 'Who did Pip find hiding under his favorite mushroom one rainy morning?',
          options: ['A shivering baby rabbit', 'A lost puppy', 'A tiny frog', 'A sleepy squirrel'],
          correctIndex: 0,
          explanation: 'One rainy morning, Pip found a shivering baby rabbit hiding under his favorite mushroom.'
        },
        {
          prompt: 'What did Pip use to make a tiny blanket for the rabbit?',
          options: ['A fallen leaf', 'A piece of paper', 'Flower petals', 'Soft grass'],
          correctIndex: 0,
          explanation: 'With a heavy sigh, Pip made a tiny blanket out of a fallen leaf.'
        },
        {
          prompt: 'What food and drink did Pip set out for the baby rabbit?',
          options: ['A thimble of water and crumbs of bread', 'A bowl of soup', 'Carrots and apples', 'A cup of warm milk'],
          correctIndex: 0,
          explanation: 'He set out a thimble of water and a few crumbs of bread.'
        },
        {
          prompt: 'How did the rabbit react after Pip helped it?',
          options: ['It stopped shivering and hopped closer to say thank you', 'It ran away into the rain', 'It hid under another mushroom', 'It fell asleep right away'],
          correctIndex: 0,
          explanation: 'Slowly, the rabbit stopped shivering and hopped closer to say thank you.'
        },
        {
          prompt: 'What surprised Pip about himself?',
          options: ['He found himself smiling for the first time in years', 'He wanted to move to a new garden', 'He could talk to flowers', 'He forgot how to grumble'],
          correctIndex: 0,
          explanation: 'To his surprise, Pip found himself smiling for the first time in years.'
        },
        {
          prompt: 'How did Pip’s garden change after that day?',
          options: ['It was always open to any creature who needed kindness', 'He built a taller fence around it', 'He moved all his mushrooms indoors', 'He never watered his flowers again'],
          correctIndex: 0,
          explanation: 'From then on, Pip’s garden was always open to any creature who needed a little kindness.'
        }
      ]
    },

    'the garden that grew together': {
      title: 'The Garden That Grew Together — Quiz',
      questions: [
        {
          prompt: 'Why did the neighborhood garden look dry at the beginning of the story?',
          options: ['Three days of hot sun had dried the soil', 'A frost froze the plants', 'Animals ate all the leaves', 'Nobody had planted seeds'],
          correctIndex: 0,
          explanation: 'Three days of hot sun had dried the soil, and the bean leaves drooped.'
        },
        {
          prompt: 'Who asked the neighbors what they could do to help the garden?',
          options: ['Ana', 'Ms. Ortiz', 'Mr. Lee', 'Nora'],
          correctIndex: 0,
          explanation: 'Ana asked the neighbors what they could do.'
        },
        {
          prompt: 'What idea did Mr. Lee suggest?',
          options: ['Collecting rain in clean barrels', 'Buying a new garden hose', 'Moving the garden indoors', 'Planting trees for shade'],
          correctIndex: 0,
          explanation: 'Mr. Lee suggested collecting rain in clean barrels.'
        },
        {
          prompt: 'Why did the children measure the roof?',
          options: ['To find a safe place for one barrel', 'To build a treehouse', 'To count the shingles', 'To hang a banner'],
          correctIndex: 0,
          explanation: 'The children measured the roof to find a safe place for one barrel.'
        },
        {
          prompt: 'Who checked the plan before they filled the barrel?',
          options: ['Ms. Ortiz', 'Ana', 'Mr. Lee', 'A firefighter'],
          correctIndex: 0,
          explanation: 'Ms. Ortiz checked the plan before they filled it.'
        },
        {
          prompt: 'How did the families share the watering job?',
          options: ['Each family chose one day to water the beds', 'One person watered every day', 'Only the children watered on weekends', 'They waited for rain every week'],
          correctIndex: 0,
          explanation: 'Then each family chose one day to water the beds.'
        },
        {
          prompt: 'How did the beans look a week later?',
          options: ['They stood tall again', 'They were still drooping', 'They turned brown', 'They were pulled out'],
          correctIndex: 0,
          explanation: 'A week later, the beans stood tall again.'
        },
        {
          prompt: 'What opened near the fence after the plants recovered?',
          options: ['Tiny white flowers', 'Big red roses', 'Yellow pumpkins', 'Purple grapes'],
          correctIndex: 0,
          explanation: 'Tiny white flowers opened near the fence.'
        },
        {
          prompt: 'What did everyone bring at harvest time?',
          options: ['A basket', 'A shovel', 'A watering can', 'A ladder'],
          correctIndex: 0,
          explanation: 'At harvest time, everyone brought a basket.'
        },
        {
          prompt: 'Why did the garden grow so well?',
          options: ['Because each person shared a small job', 'Because it rained every single day', 'Because Ana worked all alone', 'Because they bought new soil'],
          correctIndex: 0,
          explanation: 'The garden had grown because each person shared a small job.'
        }
      ]
    },

    "the river s quiet warning": {
      title: "The River's Quiet Warning — Quiz",
      questions: [
        {
          prompt: 'What caused the river to rise past the painted mark beneath Cedar Bridge?',
          options: ['Three days of rain', 'Melting snow on a mountain', 'A broken dam', 'High ocean tides'],
          correctIndex: 0,
          explanation: 'After three days of rain, the river rose past the painted mark beneath Cedar Bridge.'
        },
        {
          prompt: 'What did the fast-moving water carry along?',
          options: ['Twigs', 'Large boulders', 'Wooden boats', 'Picnic tables'],
          correctIndex: 0,
          explanation: 'The water moved fast, carrying twigs but leaving the larger branches behind.'
        },
        {
          prompt: 'What did the school team assume at first caused the muddy bank?',
          options: ['The old footpath', 'Broken tree roots', 'Fish swimming near the edge', 'Too many bridges'],
          correctIndex: 0,
          explanation: 'At first, the school team assumed the old footpath caused the muddy bank.'
        },
        {
          prompt: 'What did their measurements show about the muddy bank?',
          options: ['The bank was bare where grass had been removed', 'The river was too narrow', 'The bridge was too heavy', 'The rocks were dissolving'],
          correctIndex: 0,
          explanation: 'Their measurements showed the bank was bare where grass had been removed.'
        },
        {
          prompt: 'How do native grasses help a riverbank?',
          options: ['Their roots hold soil in place', 'Their leaves block all sunlight', 'They drink all the river water', 'They stop rain from falling'],
          correctIndex: 0,
          explanation: 'Roots from native grasses hold soil in place, while pavement sends rain quickly toward the river.'
        },
        {
          prompt: 'What did the team do to help fix the bare bank?',
          options: ['They planted grasses and placed signs asking walkers to stay on the path', 'They poured concrete over the bank', 'They built a wall of bricks', 'They closed Cedar Bridge'],
          correctIndex: 0,
          explanation: 'They planted grasses above the bank and placed signs asking walkers to stay on the path.'
        },
        {
          prompt: 'What happened a month later during another storm?',
          options: ['Less mud entered the river, although the water still rose', 'The river dried up completely', 'All the new grasses washed away', 'The mud doubled'],
          correctIndex: 0,
          explanation: 'A month later, another storm brought less mud to the river, although the water still rose.'
        },
        {
          prompt: 'Why were the students careful not to claim the plants caused every difference?',
          options: ['Rainfall had also been lighter during that storm', 'They forgot to take photos', 'Nobody visited the bridge', 'The signs had fallen down'],
          correctIndex: 0,
          explanation: 'The change did not prove the plants caused every difference; rainfall had also been lighter.'
        },
        {
          prompt: 'What three things did the students compare before drawing a conclusion?',
          options: ['Photos, rain totals, and water samples', 'Maps, library books, and weather apps', 'Leaves, pebbles, and fish', 'Footprints, bikes, and bridges'],
          correctIndex: 0,
          explanation: 'The students compared photos, rain totals, and water samples.'
        },
        {
          prompt: 'What did the students recommend for the next wet season?',
          options: ['Keeping the grasses and gathering more measurements', 'Removing all plants near the river', 'Paving the entire riverbank', 'Stopping all measurements'],
          correctIndex: 0,
          explanation: 'They recommended keeping the grasses and gathering measurements through the next wet season.'
        }
      ]
    },

    'short vowel sound practice': {
      title: 'Short Vowel Sound Practice — Quiz',
      questions: [
        {
          prompt: 'What color is Sam’s bag?',
          options: ['Red', 'Blue'],
          correctIndex: 0,
          explanation: 'Sam has a red bag.'
        },
        {
          prompt: 'What animal naps on the bag?',
          options: ['A black cat', 'A brown dog'],
          correctIndex: 0,
          explanation: 'A black cat naps on the bag.'
        },
        {
          prompt: 'What two things does Sam get?',
          options: ['A pen and a big map', 'A cup and a hat'],
          correctIndex: 0,
          explanation: 'Sam gets a pen and a big map.'
        },
        {
          prompt: 'Where does the cat sit after Sam gets the map?',
          options: ['On the map', 'On the bed'],
          correctIndex: 0,
          explanation: 'The cat sits on the map.'
        },
        {
          prompt: 'Where does Sam put the map?',
          options: ['In a box', 'In a bag'],
          correctIndex: 0,
          explanation: 'Sam puts the map in a box.'
        },
        {
          prompt: 'What does the cat do after Sam puts the map in the box?',
          options: ['The cat hops in the box', 'The cat runs out the door'],
          correctIndex: 0,
          explanation: 'Then the cat hops in the box.'
        },
        {
          prompt: 'Who grins at the end of the story?',
          options: ['Sam and the cat', 'Only Sam'],
          correctIndex: 0,
          explanation: 'Sam and the cat grin.'
        },
        {
          prompt: 'Which word from the story has the short "a" sound?',
          options: ['cat', 'pen'],
          correctIndex: 0,
          explanation: '"Cat" has the short a sound.'
        },
        {
          prompt: 'Which word from the story has the short "o" sound?',
          options: ['box', 'red'],
          correctIndex: 0,
          explanation: '"Box" has the short o sound.'
        },
        {
          prompt: 'Which word from the story has the short "i" sound?',
          options: ['big', 'bag'],
          correctIndex: 0,
          explanation: '"Big" has the short i sound.'
        }
      ]
    },

    'syllable steps the picnic': {
      title: 'Syllable Steps: The Picnic — Quiz',
      questions: [
        {
          prompt: 'What does Mia pack at the start of the story?',
          options: ['A picnic basket', 'A school backpack', 'A suitcase'],
          correctIndex: 0,
          explanation: 'Mia packs a picnic basket.'
        },
        {
          prompt: 'What two items does Mia put inside the basket?',
          options: ['A napkin and a lemon', 'An apple and a spoon', 'A book and a cup'],
          correctIndex: 0,
          explanation: 'She puts a napkin and a lemon in it.'
        },
        {
          prompt: 'Who brings a paper plate?',
          options: ['Her sister', 'Her brother', 'Her friend'],
          correctIndex: 0,
          explanation: 'Her sister brings a paper plate.'
        },
        {
          prompt: 'Where does the sunset path lead them?',
          options: ['To the garden', 'To the beach', 'To the library'],
          correctIndex: 0,
          explanation: 'They follow a sunset path to the garden.'
        },
        {
          prompt: 'What animal hops beside them?',
          options: ['A rabbit', 'A frog', 'A squirrel'],
          correctIndex: 0,
          explanation: 'A rabbit hops beside them.'
        },
        {
          prompt: 'What does Mia share with her sister?',
          options: ['A muffin', 'A sandwich', 'A cookie'],
          correctIndex: 0,
          explanation: 'Mia shares a muffin with her sister.'
        },
        {
          prompt: 'What do they do before walking home together?',
          options: ['They clean up', 'They take a nap', 'They chase the rabbit'],
          correctIndex: 0,
          explanation: 'They clean up and walk home together.'
        },
        {
          prompt: 'How many syllables are in the word "picnic"?',
          options: ['Two (pic-nic)', 'One', 'Three'],
          correctIndex: 0,
          explanation: '"Pic-nic" has two syllables.'
        },
        {
          prompt: 'How many syllables are in the word "napkin"?',
          options: ['Two (nap-kin)', 'One', 'Three'],
          correctIndex: 0,
          explanation: '"Nap-kin" has two syllables.'
        },
        {
          prompt: 'How many syllables are in the word "rabbit"?',
          options: ['Two (rab-bit)', 'One', 'Four'],
          correctIndex: 0,
          explanation: '"Rab-bit" has two syllables.'
        }
      ]
    },

    'read smoothly a garden walk': {
      title: 'Read Smoothly: A Garden Walk — Quiz',
      questions: [
        {
          prompt: 'Where do they walk in the story?',
          options: ['To the garden', 'To the store'],
          correctIndex: 0,
          explanation: 'The story begins: "We walk to the garden."'
        },
        {
          prompt: 'What do they walk past first?',
          options: ['The gate', 'The house'],
          correctIndex: 0,
          explanation: 'They walk past the gate.'
        },
        {
          prompt: 'What color are the rows they walk by?',
          options: ['Green', 'Yellow'],
          correctIndex: 0,
          explanation: 'They walk by the green rows.'
        },
        {
          prompt: 'What do they do after walking by the green rows?',
          options: ['Stop and look', 'Run and jump'],
          correctIndex: 0,
          explanation: 'The story says: "Stop and look."'
        },
        {
          prompt: 'What hums by a flower?',
          options: ['A bee', 'A fly'],
          correctIndex: 0,
          explanation: 'A bee hums by a flower.'
        },
        {
          prompt: 'Where does the bird sing from?',
          options: ['From a branch', 'From the grass'],
          correctIndex: 0,
          explanation: 'A bird sings from a branch.'
        },
        {
          prompt: 'What is the bird doing?',
          options: ['Singing', 'Sleeping'],
          correctIndex: 0,
          explanation: 'A bird sings from a branch.'
        },
        {
          prompt: 'How do they walk home?',
          options: ['Slowly', 'Fast'],
          correctIndex: 0,
          explanation: 'They walk slowly home.'
        },
        {
          prompt: 'Where are they going at the end of the walk?',
          options: ['Home', 'Back to the gate'],
          correctIndex: 0,
          explanation: 'We walk slowly home.'
        },
        {
          prompt: 'What can they do at the very end?',
          options: ['Read it once more', 'Take a test'],
          correctIndex: 0,
          explanation: 'The last line says: "We can read it once more."'
        }
      ]
    },

    'meaning makers the missing mittens': {
      title: 'Meaning Makers: The Missing Mittens — Quiz',
      questions: [
        {
          prompt: 'What was Nora looking for before recess?',
          options: ['Her red mittens', 'Her blue hat', 'Her lunchbox', 'Her notebook'],
          correctIndex: 0,
          explanation: 'Nora looked for her red mittens before recess.'
        },
        {
          prompt: 'What did Nora see resting on the empty bench?',
          options: ['A few drops of snow', 'A pair of boots', 'A green scarf', 'Muddy footprints'],
          correctIndex: 0,
          explanation: 'The bench was empty, but a few drops of snow rested on it.'
        },
        {
          prompt: 'Where did the small trail of snow lead?',
          options: ['Toward the coat hooks', 'Out to the playground', 'Into the library', 'Under a desk'],
          correctIndex: 0,
          explanation: 'She saw a small trail of snow leading toward the coat hooks.'
        },
        {
          prompt: 'Who was near the coat hooks?',
          options: ['A classmate hanging up a wet coat', 'The principal', 'A janitor', 'Nobody was there'],
          correctIndex: 0,
          explanation: 'A classmate was hanging up a wet coat nearby.'
        },
        {
          prompt: 'Where did Nora finally find her mittens?',
          options: ['Beside the coat hooks', 'Under the bench', 'Inside her backpack', 'Outside in the snow'],
          correctIndex: 0,
          explanation: 'Nora checked beside the hooks and found her mittens.'
        },
        {
          prompt: 'Who had brought Nora’s mittens inside?',
          options: ['Her classmate', 'Her teacher', 'Her sister', 'The bus driver'],
          correctIndex: 0,
          explanation: 'She thanked her classmate for bringing them inside.'
        },
        {
          prompt: 'What did Nora do after she found her mittens?',
          options: ['She joined her friends outside in the snow', 'She stayed inside to read', 'She put them in her locker and went home', 'She ate a snack'],
          correctIndex: 0,
          explanation: 'Outside, Nora joined her friends in the snow.'
        },
        {
          prompt: 'What helped Nora solve her problem?',
          options: ['Small clues, like the drops and trail of snow', 'Asking the whole school', 'Buying new mittens', 'Waiting until the next day'],
          correctIndex: 0,
          explanation: 'Small clues helped Nora solve the problem.'
        },
        {
          prompt: 'Why were there drops of snow on the bench and by the hooks?',
          options: ['Snow melted from the wet mittens and coat', 'Someone spilled ice water', 'It was snowing inside the classroom', 'A window was open'],
          correctIndex: 0,
          explanation: 'The melting snow from the wet items left a trail of drops.'
        },
        {
          prompt: 'What is the main idea of this story?',
          options: ['Paying attention to small clues can help you solve a problem', 'Always wear red mittens in winter', 'Never sit on a bench', 'Coats belong on the floor'],
          correctIndex: 0,
          explanation: 'Nora followed small clues to find her missing mittens.'
        }
      ]
    },

    'pat the cat and the red hat': {
      title: 'Pat the Cat and the Red Hat — Quiz',
      questions: [
        {
          prompt: 'Who is Pat in the story?',
          options: ['A cat', 'A dog'],
          correctIndex: 0,
          explanation: 'Pat is a cat.'
        },
        {
          prompt: 'What color is the hat in the title?',
          options: ['Red', 'Blue'],
          correctIndex: 0,
          explanation: 'The title is "Pat the Cat and the Red Hat."'
        },
        {
          prompt: 'Which word rhymes with "cat"?',
          options: ['hat', 'dog'],
          correctIndex: 0,
          explanation: '"Cat" and "hat" both end with -at.'
        },
        {
          prompt: 'Which word rhymes with "Pat"?',
          options: ['mat', 'sun'],
          correctIndex: 0,
          explanation: '"Pat" and "mat" both end with -at.'
        },
        {
          prompt: 'What vowel sound do you hear in "cat", "hat", and "Pat"?',
          options: ['Short a', 'Short o'],
          correctIndex: 0,
          explanation: 'Cat, hat, and Pat all have the short a sound.'
        },
        {
          prompt: 'Which word starts with the same sound as "red"?',
          options: ['rat', 'cat'],
          correctIndex: 0,
          explanation: '"Red" and "rat" both start with the /r/ sound.'
        },
        {
          prompt: 'Which word starts with the same sound as "hat"?',
          options: ['hop', 'sit'],
          correctIndex: 0,
          explanation: '"Hat" and "hop" both start with the /h/ sound.'
        },
        {
          prompt: 'What is a hat used for?',
          options: ['You wear it on your head', 'You put it on your feet'],
          correctIndex: 0,
          explanation: 'A hat is worn on your head.'
        },
        {
          prompt: 'Which word is an animal?',
          options: ['cat', 'hat'],
          correctIndex: 0,
          explanation: 'A cat is an animal.'
        },
        {
          prompt: 'Which word is a color?',
          options: ['red', 'mat'],
          correctIndex: 0,
          explanation: 'Red is a color.'
        }
      ]
    }
  };

  window.READPILOT_DEFAULT_QUIZZES = QUIZZES;
  window.getDefaultQuizForStory = function (title) {
    const key = normTitle(title);
    if (!key) return null;
    if (QUIZZES[key]) return JSON.parse(JSON.stringify(QUIZZES[key]));
    const foundKey = Object.keys(QUIZZES).find(k => key.indexOf(k) !== -1 || k.indexOf(key) !== -1);
    return foundKey ? JSON.parse(JSON.stringify(QUIZZES[foundKey])) : null;
  };
})();
