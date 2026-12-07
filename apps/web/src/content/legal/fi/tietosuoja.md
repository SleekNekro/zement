---
page: privacy
lang: fi
title: Tietosuojaseloste
description: Miten Zement käsittelee henkilötietoja verkkosivustolla, yhteydenottolomakkeessa ja verkkokaupassa.
draft: true
---

## 1. Rekisterinpitäjä

- **Rekisterinpitäjä:** {{name}}
- **Y-tunnus:** {{taxId}}
- **Osoite:** {{address}}
- **Sähköposti tietosuoja-asioissa:** {{email}}

Tässä selosteessa kerrotaan, miten käsittelemme henkilötietojasi asetuksen (EU) 2016/679 (yleinen tietosuoja-asetus, GDPR) sekä henkilötietojen suojasta ja digitaalisten oikeuksien takaamisesta annetun Espanjan orgaanisen lain 3/2018 (LOPDGDD) mukaisesti.

## 2. Mitä tietoja käsittelemme, miksi ja millä oikeusperusteella

### Yhteydenottolomake ja tarjouspyynnöt

- **Tiedot:** nimi, sähköposti, puhelinnumero (valinnainen), kohteen postinumero ja pinta-ala (valinnainen), valitsemasi kiinnostuksen kohde ja viestisi.
- **Tarkoitus:** vastata kyselyysi, laatia asennustarjous tai antaa tietoa ammattilaistilistä.
- **Oikeusperuste:** pyynnöstäsi toteutettavat toimenpiteet ennen sopimuksen tekemistä (GDPR 6.1 b artikla) ja muissa tapauksissa suostumuksesi, jonka annat lähettäessäsi lomakkeen (GDPR 6.1 a artikla).
- **Säilytysaika:** niin kauan kuin kyselyn käsittely edellyttää ja, jos sopimusta ei synny, enintään <span class="todo">TODO: aika (esim. 12 kuukautta)</span>.

### Asiakastili ja ammattilaistili kaupassa

- **Tiedot:** nimi, sähköposti, salasana (salattuna), osoitteet ja ammattilaistilien osalta yrityksen nimi ja Y-tunnus.
- **Tarkoitus:** hallinnoida tiliäsi, varmistaa ammattilaisasema ja soveltaa hinnastoasi.
- **Oikeusperuste:** sopimussuhde (GDPR 6.1 b artikla).
- **Säilytysaika:** niin kauan kuin tili on aktiivinen ja sen jälkeen mahdollisten vaatimusten vanhentumisaikojen ajan.

### Tilaukset

- **Tiedot:** tunniste- ja yhteystiedot, toimitus- ja laskutusosoitteet, ostetut tuotteet ja summat. Korttitietoja käsittelee suoraan maksunvälittäjä; Zement ei näe eikä tallenna niitä.
- **Tarkoitus:** käsitellä, toimittaa ja laskuttaa tilaukset sekä hoitaa palautukset ja takuuvaatimukset.
- **Oikeusperuste:** sopimuksen täytäntöönpano (GDPR 6.1 b artikla) ja vero- ja kauppaoikeudellisten velvoitteiden noudattaminen (GDPR 6.1 c artikla).
- **Säilytysaika:** lain edellyttämät ajat (kaupalliset asiakirjat 6 vuotta, Espanjan kauppalain 30 artikla; verotusasiakirjat 4 vuotta, Espanjan yleisen verolain 66 artikla).

### Alustan valokuva ja kaupan avustaja

- **Tiedot:** valokuva, jonka lataat laskuriin alustan tunnistamiseksi, ja viestit, jotka kirjoitat kaupan avustajalle. Suosittelemme, ettet sisällytä niihin tarpeettomia henkilötietoja.
- **Tarkoitus:** ehdottaa alustan tyyppiä, jonka vahvistat itse, ja vastata kysymyksiisi tuotteista, järjestelmästä ja määristä. Vastaukset tuottaa Claude, Anthropicin tekoälyjärjestelmä.
- **Oikeusperuste:** sopimusta edeltävien toimenpiteiden toteuttaminen pyynnöstäsi (GDPR 6.1 b artikla). Valokuvan tai avustajan käyttö on vapaaehtoista.
- **Säilytysaika:** Zement ei tallenna valokuvaa eikä keskustelua: ne lähetetään Anthropicille vastauksen tuottamiseksi ja hävitetään sen jälkeen. Anthropic ei käytä niitä mallien kouluttamiseen ja säilyttää niitä rajoitetun ajan ehtojensa mukaisesti (<span class="todo">TODO: vahvista säilytysaika</span>). Käyttökertojen rajoittamiseksi tallennamme IP-osoitteesi salattuna (tiivisteenä) enintään yhden päivän ajan.

### Sivuston turvallisuus ja väärinkäytösten estäminen

- **Tiedot:** IP-osoite ja pyynnön tekniset tiedot.
- **Tarkoitus:** suojata lomakkeet automaattisilta lähetyksiltä ja rajoittaa väärinkäyttöyrityksiä.
- **Oikeusperuste:** Zementin oikeutettu etu järjestelmiensä turvallisuuteen (GDPR 6.1 f artikla).
- **Säilytysaika:** IP-osoite tallennetaan salattuna (tiivisteenä) enintään 10 minuutiksi yritysten rajoittamiseksi.

Emme käytä tietojasi profilointiin emmekä tee sinuun vaikuttavia automaattisia päätöksiä. Emme lähetä markkinointiviestejä ilman ennakkosuostumustasi.

## 3. Vastaanottajat ja käsittelijät

Emme luovuta tietojasi kolmansille osapuolille, ellei laki sitä edellytä. Palvelun tuottamiseksi jotkin palveluntarjoajat käsittelevät tietoja henkilötietojen käsittelijöinä sopimusten ja suojatoimien perusteella GDPR:n 28 artiklan mukaisesti:

| Palveluntarjoaja       | Palvelu                                          | Sijainti                                 |
| ---------------------- | ------------------------------------------------ | ---------------------------------------- |
| IONOS                  | Verkkosivuston ja kaupan hosting sekä sähköposti | Euroopan unioni                          |
| Cloudflare (Turnstile) | Lomakkeen roskapostitarkistus                    | Yhdysvallat                              |
| Anthropic (Claude)     | Alustan valokuva ja kaupan avustaja              | Yhdysvallat                              |
| {{paymentProvider}}    | Tilausten maksut                                 | <span class="todo">TODO: sijainti</span> |
| {{carrier}}            | Tilausten toimitus                               | <span class="todo">TODO: sijainti</span> |

Siirrot Yhdysvaltoihin perustuvat EU:n ja Yhdysvaltojen väliseen tietosuojakehykseen (Data Privacy Framework) tai Euroopan komission hyväksymiin vakiosopimuslausekkeisiin (<span class="todo">TODO: vahvista mekanismi kunkin palveluntarjoajan osalta</span>).

## 4. Oikeutesi

Voit milloin tahansa käyttää oikeuttasi saada pääsy tietoihin, oikaista ja poistaa tietoja, vastustaa käsittelyä, rajoittaa käsittelyä ja siirtää tiedot järjestelmästä toiseen sekä peruuttaa antamasi suostumuksen kirjoittamalla osoitteeseen {{email}} ja kertomalla, mitä oikeutta haluat käyttää. Voimme pyytää sinua todistamaan henkilöllisyytesi.

Jos katsot, ettemme ole käsitelleet oikeuksiasi asianmukaisesti, voit tehdä valituksen Espanjan tietosuojaviranomaiselle (AEPD, [www.aepd.es](https://www.aepd.es)) tai asuinmaasi valvontaviranomaiselle.

## 5. Tietoturva

Käytämme riskiin nähden asianmukaisia teknisiä ja organisatorisia toimenpiteitä: salatut yhteydet (HTTPS), rajattu pääsy tietoihin, salatut salasanat ja lomakkeiden suojaus väärinkäytöksiltä.

## 6. Alaikäiset

Zementin palveluja ei ole tarkoitettu alle 14-vuotiaille. Jos olet tätä nuorempi, älä anna meille henkilötietojasi.

## 7. Muutokset tähän selosteeseen

Voimme päivittää tätä selostetta lainsäädännön tai palvelun muutosten vuoksi. Viimeisimmän päivityksen päivämäärä näkyy sivun yläosassa.
