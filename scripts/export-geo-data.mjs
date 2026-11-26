import { Country, City } from 'country-state-city';
import fs from 'fs';
import path from 'path';

const outDir = path.resolve('resources/data/geo');
fs.mkdirSync(outDir, { recursive: true });

const countries = Country.getAllCountries()
    .map((country) => country.name)
    .sort((a, b) => a.localeCompare(b));

const citiesByCountry = {};
for (const country of Country.getAllCountries()) {
    const cities = City.getCitiesOfCountry(country.isoCode) ?? [];
    const names = [...new Set(cities.map((city) => city.name))].sort((a, b) => a.localeCompare(b));
    citiesByCountry[country.name] = names.length > 0 ? names : [country.name];
}

fs.writeFileSync(path.join(outDir, 'countries.json'), JSON.stringify(countries));
fs.writeFileSync(path.join(outDir, 'cities-by-country.json'), JSON.stringify(citiesByCountry));

console.log(`Exported ${countries.length} countries to ${outDir}`);
