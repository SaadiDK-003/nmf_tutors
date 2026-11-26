import { useEffect, useState } from 'react';
import { Field } from '../ui';
import OptionSearchSelect from './OptionSearchSelect';

function toCountryOptions(countries) {
    return countries
        .map((country) => ({
            value: country.name,
            label: country.name,
            isoCode: country.isoCode,
        }))
        .sort((a, b) => a.label.localeCompare(b.label));
}

function toCityOptions(cities, countryName) {
    const names = [...new Set(cities.map((city) => city.name))].sort((a, b) => a.localeCompare(b));

    if (names.length === 0) {
        return [{ value: countryName, label: countryName }];
    }

    return names.map((name) => ({ value: name, label: name }));
}

export default function CountryCityFields({
    countryField,
    cityField,
    errors = {},
    country = '',
    city = '',
    onCountryChange,
    onCityChange,
}) {
    const [countryValue, setCountryValue] = useState(country);
    const [cityValue, setCityValue] = useState(city);
    const [countryOptions, setCountryOptions] = useState([]);
    const [cityOptions, setCityOptions] = useState([]);
    const [loadingCountries, setLoadingCountries] = useState(true);
    const [loadingCities, setLoadingCities] = useState(false);

    useEffect(() => {
        let cancelled = false;

        setLoadingCountries(true);
        import('country-state-city')
            .then(({ Country }) => {
                if (cancelled) {
                    return;
                }
                setCountryOptions(toCountryOptions(Country.getAllCountries()));
            })
            .finally(() => {
                if (!cancelled) {
                    setLoadingCountries(false);
                }
            });

        return () => {
            cancelled = true;
        };
    }, []);

    useEffect(() => {
        let cancelled = false;

        if (!countryValue) {
            setCityOptions([]);
            setLoadingCities(false);
            return undefined;
        }

        setLoadingCities(true);
        import('country-state-city')
            .then(({ City, Country }) => {
                if (cancelled) {
                    return;
                }

                const match = Country.getAllCountries().find((item) => item.name === countryValue);
                const cities = match ? (City.getCitiesOfCountry(match.isoCode) ?? []) : [];
                setCityOptions(toCityOptions(cities, countryValue));
            })
            .finally(() => {
                if (!cancelled) {
                    setLoadingCities(false);
                }
            });

        return () => {
            cancelled = true;
        };
    }, [countryValue]);

    const countryRequired = Boolean(countryField?.is_required);
    const cityRequired = Boolean(cityField?.is_required);

    return (
        <>
            <Field label={countryField?.label ?? 'Country'} error={errors.country}>
                <OptionSearchSelect
                    name="country"
                    options={countryOptions}
                    value={countryValue}
                    onChange={(next) => {
                        setCountryValue(next);
                        setCityValue('');
                        onCountryChange?.(next);
                        onCityChange?.('');
                    }}
                    required={countryRequired}
                    disabled={loadingCountries}
                    placeholder={loadingCountries ? 'Loading countries…' : 'Search country…'}
                />
            </Field>

            <Field label={cityField?.label ?? 'City'} error={errors.city}>
                <OptionSearchSelect
                    name="city"
                    options={cityOptions}
                    value={cityValue}
                    onChange={(next) => {
                        setCityValue(next);
                        onCityChange?.(next);
                    }}
                    required={cityRequired}
                    disabled={!countryValue || loadingCities}
                    placeholder={
                        !countryValue
                            ? 'Select a country first'
                            : loadingCities
                              ? 'Loading cities…'
                              : 'Search city…'
                    }
                />
            </Field>
        </>
    );
}
