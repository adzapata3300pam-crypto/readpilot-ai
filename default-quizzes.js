(function () {
  'use strict';

  function normTitle(t) {
    return String(t || '').toLowerCase().replace(/[^a-z0-9]+/g, ' ').trim();
  }

  const QUIZZES = {
    'first day in school': {
      title: 'First Day in School — Exercise 1',
      questions: [
        {
          prompt: 'What grade were the children in?',
          options: ['Grade One', 'Grade Two', 'Grade Four'],
          correctIndex: 1,
          explanation: 'The story says: "The Grade Two children were happy."'
        },
        {
          prompt: "Whose father was a driver?",
          options: ["Edna's father", "Lucita's father", "Rolando's father"],
          correctIndex: 2,
          explanation: 'Rolando said: "My father is a driver."'
        },
        {
          prompt: 'Who lived in Tondo?',
          options: ['Edna', 'Lucita', 'Rolando'],
          correctIndex: 1,
          explanation: 'Lucita said: "I live in Tondo."'
        },
        {
          prompt: 'Who was not seven years old?',
          options: ['Edna', 'Lucita', 'Rolando'],
          correctIndex: 2,
          explanation: 'Rolando said: "I am eight years old."'
        },
        {
          prompt: "What was Edna's father?",
          options: ['A driver', 'A doctor', 'A teacher'],
          correctIndex: 2,
          explanation: 'Edna said: "My father is a teacher."'
        }
      ]
    },

    'dario s pet': {
      title: "Dario's Pet — Exercise 2",
      questions: [
        {
          prompt: 'What was Dario doing?',
          options: ['Playing', 'Sleeping', 'Drawing'],
          correctIndex: 2,
          explanation: 'Dario was drawing his pet dog.'
        },
        {
          prompt: "What was Dario's pet?",
          options: ['A cat', 'A pig', 'A dog'],
          correctIndex: 2,
          explanation: 'He was drawing his pet dog.'
        },
        {
          prompt: 'What did Dario call his pet?',
          options: ['Spotty', 'Brownie', 'Doggie'],
          correctIndex: 0,
          explanation: 'Dario wrote: "His name is Spotty."'
        },
        {
          prompt: 'What did Dario write under his drawing?',
          options: ['A story', 'A poem', 'A paragraph'],
          correctIndex: 0,
          explanation: 'The passage says: "He wrote a story under it."'
        },
        {
          prompt: "Who was Dario's playmate?",
          options: ['His dog', 'His sister', 'His brother'],
          correctIndex: 0,
          explanation: 'Dario wrote about Spotty: "He is my playmate."'
        }
      ]
    },

    'going to market': {
      title: 'Going to Market — Exercise 3',
      questions: [
        {
          prompt: 'Where did Josie go?',
          options: ['To school', 'To market', 'To church'],
          correctIndex: 1,
          explanation: 'Josie went to market with her mother.'
        },
        {
          prompt: 'What time of the day was it?',
          options: ['Night', 'Morning', 'Afternoon'],
          correctIndex: 1,
          explanation: 'The story begins: "One Saturday morning, Josie went to market with her mother."'
        },
        {
          prompt: 'Which of these did Josie not see in the market?',
          options: ['Fish', 'Chickens', 'Vegetables'],
          correctIndex: 1,
          explanation: 'She saw many kinds of fish, vegetables and fruits (chickens are not mentioned).'
        },
        {
          prompt: 'Which of these did Mother buy?',
          options: ['Rice', 'Corn', 'Mongo'],
          correctIndex: 2,
          explanation: 'Mother said: "I will buy mongo and eggs instead."'
        },
        {
          prompt: 'Which of these did Mother not buy?',
          options: ['Meat', 'Pechay', 'Tomatoes'],
          correctIndex: 0,
          explanation: 'Mother said: "No, Josie, meat and fish cost much."'
        }
      ]
    },

    'at the rizal park': {
      title: 'At the Rizal Park — Exercise 4',
      questions: [
        {
          prompt: 'What day is it?',
          options: ['Sunday', 'Monday', 'Tuesday'],
          correctIndex: 0,
          explanation: 'The story begins: "It is Sunday."'
        },
        {
          prompt: 'What are in the ponds?',
          options: ['Fish', 'Grass', 'Flowers'],
          correctIndex: 0,
          explanation: 'The passage says: "The fish in the ponds are of many colors."'
        },
        {
          prompt: 'What are in bloom?',
          options: ['The fish', 'The flowers', 'The fountains'],
          correctIndex: 1,
          explanation: 'The passage says: "The flowers are in bloom."'
        },
        {
          prompt: 'Who wants to play?',
          options: ['Bing', 'Father', 'Mother'],
          correctIndex: 0,
          explanation: 'Bing said: "I want to play on the green grass."'
        },
        {
          prompt: 'What does Mother say that are beautiful?',
          options: ['The fish', 'The flowers', 'The fountains'],
          correctIndex: 2,
          explanation: 'Mother said: "Let us watch the beautiful fountains."'
        }
      ]
    },

    'helping mother': {
      title: 'Helping Mother — Exercise 5',
      questions: [
        {
          prompt: 'What grade was Merla in?',
          options: ['Grade One', 'Grade Two', 'Grade Three'],
          correctIndex: 1,
          explanation: 'The story says: "Merla, a Grade Two pupil..."'
        },
        {
          prompt: 'Where does Merla help?',
          options: ['At home', 'In school', 'In the church'],
          correctIndex: 0,
          explanation: 'The passage asks: "Do you help at home like Merla does?"'
        },
        {
          prompt: 'Where does Merla buy bread?',
          options: ['From the bakery', 'From the market', 'From the grocery'],
          correctIndex: 0,
          explanation: 'In the morning Merla buys bread from a big bakery.'
        },
        {
          prompt: 'What do they do with the bread?',
          options: ['They sell them.', 'They eat all of them.', 'They give them away.'],
          correctIndex: 0,
          explanation: 'They sell the bread in their store.'
        },
        {
          prompt: 'What does Merla do to help her mother?',
          options: ['She helps in the store.', 'She cleans the house.', 'She washes the clothes.'],
          correctIndex: 0,
          explanation: 'She helps her mother sell in their little store and close it at night.'
        }
      ]
    },

    'recess time': {
      title: 'Recess Time — Exercise 6',
      questions: [
        {
          prompt: 'What did the bell signal?',
          options: ['Time for recess', 'Time to go home', 'Time to stop playing'],
          correctIndex: 0,
          explanation: 'The passage says: "It was the bell for recess."'
        },
        {
          prompt: 'Did all the children go out to play?',
          options: ['Yes', 'No', 'Perhaps'],
          correctIndex: 1,
          explanation: 'Some went out to play, others went to the toilet, and some went to the school canteen.'
        },
        {
          prompt: 'What did Elsa buy?',
          options: ['A sandwich', 'A chocolate', 'A banana'],
          correctIndex: 2,
          explanation: '"I will buy a banana," Elsa said.'
        },
        {
          prompt: 'Who bought a sandwich?',
          options: ['Elsa', 'Anita', 'Norma'],
          correctIndex: 1,
          explanation: 'Anita looked at her money and said, "I will buy a sandwich."'
        },
        {
          prompt: 'Where did the children buy food?',
          options: ['From the school clinic', 'From the sari-sari store', 'From the school canteen'],
          correctIndex: 2,
          explanation: 'They went to the school canteen to buy something to eat.'
        }
      ]
    },

    'a trip to baguio': {
      title: 'A Trip to Baguio — Exercise 7',
      questions: [
        {
          prompt: 'Where were Nardo and his father going?',
          options: ['To Manila', 'To Baguio', 'To Quezon City'],
          correctIndex: 1,
          explanation: 'Nardo and his father were on a bus going to Baguio.'
        },
        {
          prompt: 'Which was true about the mountains?',
          options: ['They were blue.', 'They were high.', 'They were small.'],
          correctIndex: 1,
          explanation: 'Nardo said: "Those mountains are very high."'
        },
        {
          prompt: 'What did Father ask Nardo to look at?',
          options: ['The river', 'The trees', 'The mountains'],
          correctIndex: 0,
          explanation: 'Father said "Look down," and Nardo saw the river.'
        },
        {
          prompt: 'What was said about the water?',
          options: ['It was clear.', 'It was white.', 'It was clear and clean.'],
          correctIndex: 2,
          explanation: 'Nardo said: "Its water is clear and clean."'
        },
        {
          prompt: 'Why did Father and Nardo have their sweaters on?',
          options: ['It was a hot day.', 'It was a cold day.', 'It was a windy day.'],
          correctIndex: 1,
          explanation: 'It was a very cold day so they had their sweaters on.'
        }
      ]
    },

    'edgar s bicycle': {
      title: "Edgar's Bicycle — Exercise 8",
      questions: [
        {
          prompt: 'What time of the day was it?',
          options: ['Evening', 'Morning', 'Afternoon'],
          correctIndex: 1,
          explanation: 'Edgar and Edna were playing together one morning.'
        },
        {
          prompt: 'Who had a new bicycle?',
          options: ['Edna', 'Edgar', 'Father'],
          correctIndex: 1,
          explanation: 'Edgar said Father gave him the bicycle yesterday.'
        },
        {
          prompt: 'What was the color of the bicycle?',
          options: ['White', 'Red', 'Blue'],
          correctIndex: 2,
          explanation: 'Edna said: "It is blue and new."'
        },
        {
          prompt: 'Who went riding around the house?',
          options: ['Father', 'Edna', 'Edgar'],
          correctIndex: 1,
          explanation: 'Edna rode around the house.'
        },
        {
          prompt: 'Who gave the bicycle to Edgar?',
          options: ['Edna', 'His Father', 'His Mother'],
          correctIndex: 1,
          explanation: 'Edgar said: "Father gave me this bicycle only yesterday."'
        }
      ]
    },

    'independence day': {
      title: 'Independence Day — Exercise 9',
      questions: [
        {
          prompt: 'What is celebrated on June 12?',
          options: ['All Souls Day', 'Christmas Day', 'Independence Day'],
          correctIndex: 2,
          explanation: 'Norma said: "Tomorrow is June 12. We will celebrate our Independence Day."'
        },
        {
          prompt: 'Who will have no classes?',
          options: ['Mother', 'Norma', 'Father'],
          correctIndex: 1,
          explanation: 'Norma told her mother: "We don\'t have classes, Mother."'
        },
        {
          prompt: 'Where does Norma want to go?',
          options: ['To the mall', 'To the Rizal Park', 'To Nayong Pilipino'],
          correctIndex: 1,
          explanation: 'Norma said: "Please, Mother, let us go to the Rizal Park."'
        },
        {
          prompt: 'Who else will go to the Rizal Park?',
          options: ['Uncle Ben', 'Brother Jun', 'Nelly and Bella'],
          correctIndex: 2,
          explanation: 'Mother said: "Tell Nelly and Bella to get ready for tomorrow."'
        },
        {
          prompt: 'What will they see?',
          options: ['A show', 'A dance', 'A parade'],
          correctIndex: 2,
          explanation: 'Mother said: "We shall all go and see the parade."'
        }
      ]
    },

    'a good helper': {
      title: 'A Good Helper — Exercise 10',
      questions: [
        {
          prompt: 'What is Josefa?',
          options: ['A good cook', 'A good helper', 'A good washer'],
          correctIndex: 1,
          explanation: 'The passage says: "One such good helper is Josefa."'
        },
        {
          prompt: 'What grade is she in?',
          options: ['Grade Two', 'Grade Four', 'Grade Three'],
          correctIndex: 0,
          explanation: 'The story says: "Josefa is in Grade Two like you."'
        },
        {
          prompt: 'What does she buy from the store?',
          options: ['Bed', 'Plants', 'Bread'],
          correctIndex: 2,
          explanation: 'She buys bread from the store.'
        },
        {
          prompt: 'What does she prepare?',
          options: ['The garden', 'The bed for sleeping', 'The table for breakfast'],
          correctIndex: 2,
          explanation: 'She sets the table for breakfast.'
        },
        {
          prompt: 'When does she study?',
          options: ['At night', 'In the morning', 'In the afternoon'],
          correctIndex: 2,
          explanation: 'Then she studies her lessons in the afternoon.'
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
