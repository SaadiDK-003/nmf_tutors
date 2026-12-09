/**
 * Dynamic Expo config. Expo loads app.json into `config` automatically.
 * Local: ./google-services.json (gitignored).
 * EAS: file env var GOOGLE_SERVICES_JSON (secret) for preview/production.
 *
 * @param {{ config: import('expo/config').ExpoConfig }} context
 * @returns {import('expo/config').ExpoConfig}
 */
module.exports = ({ config }) => ({
  ...config,
  android: {
    ...config.android,
    googleServicesFile:
      process.env.GOOGLE_SERVICES_JSON ?? './google-services.json',
  },
});
