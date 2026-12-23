/**
 * Alpine's CSP build cannot evaluate `JSON.parse(...)`, which is what Blade's @js() renders for arrays and objects.
 * Game components therefore receive their configuration as a JSON string and decode it here, in plain JavaScript.
 */
export const withJsonConfig = (factory) => (config) => factory(typeof config === 'string' ? JSON.parse(config) : config);
