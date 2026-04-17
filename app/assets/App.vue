<template>
  <v-app>
    <v-main class="app-shell">
      <v-container class="py-10">
        <v-row justify="center">
          <v-col cols="12" md="8" lg="6">
            <v-card elevation="10" rounded="xl">
              <v-card-item>
                <div class="text-overline mb-2 text-medium-emphasis">Symfony + Vue 3 + Vuetify</div>
                <v-card-title class="text-h4 font-weight-bold">
                  Vite fonctionne correctement
                </v-card-title>
                <v-card-subtitle class="mt-2">
                  L'application Vue est montee depuis <code>assets/app.js</code>.
                </v-card-subtitle>
              </v-card-item>

              <v-card-text class="pt-2">
                <v-alert type="success" variant="tonal" class="mb-6">
                  Vue 3, Vite et Vuetify sont installes et integres a Symfony.
                </v-alert>

                <div class="d-flex flex-wrap ga-3">
                  <v-chip color="primary" variant="flat">Vue 3</v-chip>
                  <v-chip color="secondary" variant="flat">Vite</v-chip>
                  <v-chip color="success" variant="flat">Vuetify</v-chip>
                </div>
              </v-card-text>
            </v-card>
          </v-col>
        </v-row>
      </v-container>
    </v-main>
  </v-app>
</template>

<style scoped>
.app-shell {
  min-height: 100vh;
  background:
    radial-gradient(circle at top left, rgba(32, 99, 155, 0.16), transparent 30%),
    linear-gradient(135deg, #f6efe4 0%, #e6eef7 100%);
}
</style>
