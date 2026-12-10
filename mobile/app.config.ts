import type { ConfigContext, ExpoConfig } from 'expo/config';

export default ({ config }: ConfigContext): ExpoConfig => {
  const androidMapsKey = process.env.ANDROID_GOOGLE_MAPS_KEY;
  return {
    ...config,
    name: config.name ?? 'Măm Pet',
    slug: config.slug ?? 'mam-pet',
    plugins: [
      ...(config.plugins ?? []),
      ...(androidMapsKey ? [['react-native-maps', { androidGoogleMapsApiKey: androidMapsKey }] as [string, object]] : []),
    ],
  };
};
