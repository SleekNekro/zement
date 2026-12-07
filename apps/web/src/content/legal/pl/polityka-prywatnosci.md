---
page: privacy
lang: pl
title: Polityka prywatności
description: Jak Zement przetwarza dane osobowe w serwisie, formularzu kontaktowym i sklepie internetowym.
draft: true
---

## 1. Administrator danych

- **Administrator:** {{name}}
- **NIP (CIF):** {{taxId}}
- **Adres:** {{address}}
- **E-mail w sprawach prywatności:** {{email}}

Niniejsza polityka wyjaśnia, jak przetwarzamy Twoje dane osobowe zgodnie z rozporządzeniem (UE) 2016/679 (RODO) oraz hiszpańską ustawą organiczną 3/2018 o ochronie danych osobowych i gwarancji praw cyfrowych (LOPDGDD).

## 2. Jakie dane przetwarzamy, w jakim celu i na jakiej podstawie prawnej

### Formularz kontaktowy i zapytania o wycenę

- **Dane:** imię i nazwisko, e-mail, telefon (opcjonalnie), kod pocztowy i powierzchnia inwestycji (opcjonalnie), wybrany obszar zainteresowania i Twoja wiadomość.
- **Cel:** odpowiedź na Twoje zapytanie, przygotowanie wyceny aplikacji lub informacja o koncie profesjonalnym.
- **Podstawa prawna:** podjęcie działań na Twoje żądanie przed zawarciem umowy (art. 6 ust. 1 lit. b RODO), a w pozostałych przypadkach Twoja zgoda wyrażona przy wysłaniu formularza (art. 6 ust. 1 lit. a RODO).
- **Okres przechowywania:** przez czas niezbędny do obsługi zapytania, a jeśli nie dojdzie do zawarcia umowy, maksymalnie przez <span class="todo">TODO: okres (np. 12 miesięcy)</span>.

### Konto klienta i konto profesjonalne w sklepie

- **Dane:** imię i nazwisko, e-mail, hasło (zaszyfrowane), adresy, a w przypadku kont profesjonalnych nazwa firmy i NIP.
- **Cel:** zarządzanie Twoim kontem, weryfikacja statusu profesjonalisty i zastosowanie Twojego cennika.
- **Podstawa prawna:** stosunek umowny (art. 6 ust. 1 lit. b RODO).
- **Okres przechowywania:** przez czas aktywności konta, a następnie przez okres przedawnienia ewentualnych roszczeń.

### Zamówienia

- **Dane:** dane identyfikacyjne i kontaktowe, adresy dostawy i rozliczeniowe, zakupione produkty i kwoty. Dane kart są przetwarzane bezpośrednio przez bramkę płatniczą; Zement ich nie widzi ani nie przechowuje.
- **Cel:** realizacja, wysyłka i fakturowanie zamówień oraz obsługa zwrotów i reklamacji.
- **Podstawa prawna:** wykonanie umowy (art. 6 ust. 1 lit. b RODO) oraz wypełnienie obowiązków prawnych wynikających z przepisów podatkowych i handlowych (art. 6 ust. 1 lit. c RODO).
- **Okres przechowywania:** przez okresy wymagane przepisami (6 lat dla dokumentacji handlowej, art. 30 hiszpańskiego Kodeksu handlowego; 4 lata dla dokumentacji podatkowej, art. 66 hiszpańskiej Ordynacji podatkowej).

### Zdjęcie podłoża i asystent sklepu

- **Dane:** zdjęcie, które przesyłasz w kalkulatorze, aby rozpoznać podłoże, oraz wiadomości, które piszesz do asystenta sklepu. Zalecamy, aby nie umieszczać w nich niepotrzebnych danych osobowych.
- **Cel:** zaproponowanie rodzaju podłoża, który potwierdzasz samodzielnie, oraz odpowiedzi na Twoje pytania o produkty, system i ilości. Odpowiedzi generuje Claude, system sztucznej inteligencji firmy Anthropic.
- **Podstawa prawna:** podjęcie działań na Twoje żądanie przed zawarciem umowy (art. 6 ust. 1 lit. b RODO). Korzystanie ze zdjęcia lub asystenta jest dobrowolne.
- **Okres przechowywania:** Zement nie przechowuje ani zdjęcia, ani rozmowy: są one przesyłane do Anthropic w celu wygenerowania odpowiedzi, a następnie usuwane. Anthropic nie wykorzystuje ich do trenowania swoich modeli i przechowuje je przez ograniczony czas zgodnie ze swoimi warunkami (<span class="todo">TODO: potwierdzić okres</span>). Aby ograniczyć liczbę użyć, przechowujemy Twój adres IP w postaci zaszyfrowanej (skrót, hash) maksymalnie przez jeden dzień.

### Bezpieczeństwo strony i zapobieganie nadużyciom

- **Dane:** adres IP i techniczne dane żądania.
- **Cel:** ochrona formularzy przed automatycznym wysyłaniem i ograniczanie prób nadużyć.
- **Podstawa prawna:** prawnie uzasadniony interes Zement w zapewnieniu bezpieczeństwa systemów (art. 6 ust. 1 lit. f RODO).
- **Okres przechowywania:** adres IP jest przechowywany w postaci zaszyfrowanej (skrót, hash) maksymalnie przez 10 minut w celu ograniczenia prób.

Nie wykorzystujemy Twoich danych do profilowania i nie podejmujemy wobec Ciebie zautomatyzowanych decyzji. Nie wysyłamy informacji marketingowych bez Twojej uprzedniej zgody.

## 3. Odbiorcy i podmioty przetwarzające

Nie przekazujemy Twoich danych osobom trzecim, chyba że wymagają tego przepisy. Do świadczenia usługi niektórzy dostawcy mają do nich dostęp jako podmioty przetwarzające, na podstawie umów i zabezpieczeń zgodnych z art. 28 RODO:

| Dostawca               | Usługa                                      | Lokalizacja                                 |
| ---------------------- | ------------------------------------------- | ------------------------------------------- |
| IONOS                  | Hosting serwisu i sklepu oraz poczta e-mail | Unia Europejska                             |
| Cloudflare (Turnstile) | Weryfikacja antyspamowa formularza          | Stany Zjednoczone                           |
| Anthropic (Claude)     | Zdjęcie podłoża i asystent sklepu           | Stany Zjednoczone                           |
| {{paymentProvider}}    | Płatności za zamówienia                     | <span class="todo">TODO: lokalizacja</span> |
| {{carrier}}            | Dostawa zamówień                            | <span class="todo">TODO: lokalizacja</span> |

Przekazywanie danych do Stanów Zjednoczonych odbywa się na podstawie Ramowych zasad ochrony prywatności danych UE-USA (EU-US Data Privacy Framework) lub standardowych klauzul umownych zatwierdzonych przez Komisję Europejską (<span class="todo">TODO: potwierdzić mechanizm dla każdego dostawcy</span>).

## 4. Twoje prawa

W każdej chwili możesz skorzystać z prawa dostępu, sprostowania, usunięcia, sprzeciwu, ograniczenia przetwarzania i przenoszenia danych oraz wycofać udzieloną zgodę, pisząc na adres {{email}} i wskazując, z którego prawa chcesz skorzystać. Możemy poprosić Cię o potwierdzenie tożsamości.

Jeśli uważasz, że nie zrealizowaliśmy prawidłowo Twoich praw, możesz złożyć skargę do hiszpańskiej Agencji Ochrony Danych (AEPD, [www.aepd.es](https://www.aepd.es)) lub do organu nadzorczego w kraju Twojego zamieszkania.

## 5. Bezpieczeństwo

Stosujemy środki techniczne i organizacyjne odpowiednie do ryzyka: szyfrowane połączenia (HTTPS), ograniczony dostęp do danych, szyfrowane hasła i ochronę formularzy przed nadużyciami.

## 6. Małoletni

Usługi Zement nie są skierowane do osób poniżej 14. roku życia. Jeśli nie ukończyłeś 14 lat, nie przekazuj nam danych osobowych.

## 7. Zmiany polityki

Możemy aktualizować niniejszą politykę w związku ze zmianami prawnymi lub zmianami usługi. Data ostatniej aktualizacji jest podana na początku strony.
