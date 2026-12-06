# Plan: readers in the USA (2026-12-05)

Owner: "Make some plan with the team, what engine section or features we can add, that will have usa readers."
Team: audience researcher (web, US census and Pew figures) and product/SEO strategist (about 75 Google autocomplete checks for the US, a review of what the site already has). Why the US: an ad click there pays about 10 times India (unverified CPC figures, docs/ADSENSE-PLAN.md).

## Who the readers are
- **About 495,000 people in the US speak Bengali at home** (American Community Survey 2025, up 53% since 2016). New York has 36%. NY, California and New Jersey together have more than half. https://usafacts.org/explainers/how-many-people-speak-a-language-other-than-english-at-home/language/bengali
- **Bangladeshi Americans:** about 300,000. 29% were born in the US, and **the median age of those born in the US is 10.6**, so there are many young children with immigrant parents. Main areas: New York 110k, Detroit 18k, Washington DC 15k. https://www.pewresearch.org/race-and-ethnicity/fact-sheet/asian-americans-bangladeshis-in-the-u-s/
- **West Bengal families:** no official count. They show up through the Durga Puja associations (BAGA, BAGC, Kallol, Prabasi…).
- **Students:** CUNY, Cornell, Penn, Chicago and UT Austin teach Bengali. American schools read Tagore.
- **Duolingo has no Bengali course** (a competitor's blog says so; unverified). "Learn Bengali" in English is open ground.

So the US reader is mostly **a parent who wants their child to keep Bengali**, then the **adult learner or partner**, then the **student**. They search in English.

## The plan, in order
Size: S small, M medium, L large. Everything reuses data the site has already checked.

| # | What | US searches seen (autocomplete) | Builds on | Size |
|---|---|---|---|---|
| 1 | **Printable Bengali alphabet charts, worksheets and flashcards (English pages, US Letter)** | "bengali alphabet chart pdf / with english / printable", "bengali alphabet worksheet pdf", "bengali flashcards pdf" | the course charts, `/worksheets`, the handwriting-sheet tool, LearnCourse words and pictures | S–M |
| 2 | **Festival times in US cities**: New York, Chicago, Houston, Denver, Los Angeles on one page per festival per year ("Durga Puja 2027 in the USA: dates and times") and an English "puja time in your time zone" | "durga puja 2027 usa / new york", "saraswati puja 2027 time", "panchang usa" | the checked tithi times (D302, D359), `/festivals/` | S |
| 3 | **Bengali baby names in English** ("Bengali Boy Names Starting with A, with Meanings"), only where the Bengali page is live with 25 or more names | "bengali boy names starting with a", "bengali girl names with meaning", "bengali muslim girl names" | the dictionary-checked names (D316) | S–M |
| 4 | **More words, phrases and proverbs in English**: endearments, "words with no English word", how to say "I love you", proverbs with translation | "bengali words for family members", "how to say i love you in bengali", "bengali proverbs with english translation" | BengaliWords (D384), phrases, Proverbs | S |
| 5 | **Your name in Bengali, in calligraphy**: 3–4 styles and a printable gift card | "write my name in bengali", "bengali calligraphy generator" | `/your-name-in-bengali/` | M |
| 6 | **More of Tagore's own English, for students and parents**: The Crescent Moon (children's poems, 1913), The Gardener, Stray Birds, then the stories (Cabuliwallah) | "stray birds tagore", "tagore poems for kids", "kabuliwala english story" | the Gitanjali format (D384), word for word from Gutenberg | M per book |
| 7 | **Children's poems with our own English translation** (Sukumar Ray, Abol Tabol): the Bengali text plus a translation a person has checked | "abol tabol english translation", "sukumar ray poems" | the children's poems (D302) | M |
| 8 | **Bengali calendar 2027 in English, with English dates** | "bengali calendar 2027 with english date", "pohela boishakh 2027" | BanglaDate, the calendar PDF | S–M |
| 9 | **English explainers on festivals and culture** (Pohela Boishakh, Mother Language Day, wedding customs, sweets), every fact checked by a person, our own pictures only | "what is pohela boishakh", "international mother language day 2027", "bengali sweets names" | FestivalEnglish | M |

**Not now:**
- A Durga Puja USA directory or a list of US Bengali associations: venues change every year, and wrong entries would hurt trust. Possible later if the committees send in their own listing, checked in /desk.
- A dictionary: big sites own those searches, and thin word pages are an AdSense risk.
- Eid or Ramadan times in the US: mosques differ, so there is no single right date.
- Recipes and translation tools.

**Built (D385):** items 1, 2 and 3.

## Rules for all of it
- An English page goes live only when the data behind it is full (25+ names, checked times). Thin templated pages are the main AdSense risk.
- Each English page links to its Bengali page and back. The Bengali pages stay first.
- Copy texts word for word from public-domain sources and test them against a saved copy. Never use Satyajit Ray's or Sukanta Chaudhuri's translations (still in copyright).
- A native editor checks the regional words (West Bengal, Bangladesh, Sylheti).

## Owner decisions
1. **New addresses**, for example `/festivals/usa/`, English baby-name pages, English poem and calendar pages.
2. **Whether English pages may be published automatically** like their Bengali ones (D301, D316), or wait in /desk for a person.
3. **Our own English translations** of children's poems (item 7), published after a person checks them.
4. **A calligraphy font** kept on our server (item 5; a new dependency).

## How we'll know
After a month of each step, look at the AdSense country report (US share, US RPM) and Search Console (US clicks) and move effort to what works.
