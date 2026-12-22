// The end point and the key are server-side runtime settings (NUXT_GRAPHQL_ENDPOINT, NUXT_GRAPHQL_KEY in .env):
// the pages ask the server route /api/graphql of this app, which asks the site, so the key never reaches a browser.
export default defineNuxtConfig( {
  compatibilityDate: '2025-07-15',
  // Nuxt 4 looks for the app in app/; this kit keeps the flat layout the generator writes to.
  srcDir: '.',
  app: { head: { title: '__EXP_SITE__' } },
  runtimeConfig: {
    graphqlEndpoint: '__EXP_ENDPOINT__',
    graphqlKey: '',
  },
} );
