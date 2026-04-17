<template>
  <v-app>
    <v-main class="app-shell">
      <v-container class="py-10 py-md-14">
        <v-row justify="center">
          <v-col cols="12" lg="10">
            <div class="hero-copy mb-8">
              <div class="eyebrow mb-3">newPostman API</div>
              <h1 class="text-h3 text-md-h2 font-weight-black mb-3">
                Backend MySQL, payloads nettoyes, reponses JSON coherentes.
              </h1>
              <p class="text-body-1 text-medium-emphasis">
                Les endpoints de workspace, projet, collection, environnement et execution de requetes
                suivent maintenant une enveloppe uniforme avec validation plus stricte et colonnes MySQL adaptees.
              </p>
            </div>

            <v-row class="mb-4" dense>
              <v-col cols="12" md="4">
                <v-card class="panel-card h-100" rounded="xl" elevation="0">
                  <v-card-text>
                    <div class="panel-kicker">Contrat API</div>
                    <div class="text-h6 font-weight-bold mb-2">`data` / `error`</div>
                    <p class="text-body-2 text-medium-emphasis mb-0">
                      Reponses de succes enveloppees dans <code>data</code>, erreurs structurees avec code,
                      message et details de validation.
                    </p>
                  </v-card-text>
                </v-card>
              </v-col>
              <v-col cols="12" md="4">
                <v-card class="panel-card h-100" rounded="xl" elevation="0">
                  <v-card-text>
                    <div class="panel-kicker">Stockage</div>
                    <div class="text-h6 font-weight-bold mb-2">MySQL 8.4</div>
                    <p class="text-body-2 text-medium-emphasis mb-0">
                      Colonnes JSON pour les structures API et LONGTEXT pour les corps lourds, sans dependance PostgreSQL.
                    </p>
                  </v-card-text>
                </v-card>
              </v-col>
              <v-col cols="12" md="4">
                <v-card class="panel-card h-100" rounded="xl" elevation="0">
                  <v-card-text>
                    <div class="panel-kicker">Documentation</div>
                    <div class="text-h6 font-weight-bold mb-2">`GET /api/docs`</div>
                    <p class="text-body-2 text-medium-emphasis mb-0">
                      Un point d'entree leger liste les ressources exposees et les champs prefers pour les payloads.
                    </p>
                  </v-card-text>
                </v-card>
              </v-col>
            </v-row>

            <v-card class="endpoint-card" rounded="xl" elevation="0">
              <v-card-item>
                <v-card-title class="text-h5 font-weight-bold">Endpoints principaux</v-card-title>
                <v-card-subtitle>Extraits utiles pour demarrer rapidement</v-card-subtitle>
              </v-card-item>
              <v-card-text>
                <div class="endpoint-grid">
                  <div class="endpoint-item">
                    <span class="method get">GET</span>
                    <code>/api/workspaces</code>
                  </div>
                  <div class="endpoint-item">
                    <span class="method post">POST</span>
                    <code>/api/workspaces/{id}/projects</code>
                  </div>
                  <div class="endpoint-item">
                    <span class="method post">POST</span>
                    <code>/api/collections/{id}/requests</code>
                  </div>
                  <div class="endpoint-item">
                    <span class="method patch">PATCH</span>
                    <code>/api/requests/{id}</code>
                  </div>
                  <div class="endpoint-item">
                    <span class="method post">POST</span>
                    <code>/api/requests/{id}/execute</code>
                  </div>
                  <div class="endpoint-item">
                    <span class="method get">GET</span>
                    <code>/api/docs</code>
                  </div>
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
    radial-gradient(circle at top left, rgba(218, 119, 44, 0.22), transparent 28%),
    radial-gradient(circle at bottom right, rgba(27, 96, 127, 0.18), transparent 32%),
    linear-gradient(135deg, #f4efe7 0%, #eef4f6 52%, #e3edf4 100%);
}

.hero-copy {
  max-width: 820px;
}

.eyebrow {
  display: inline-flex;
  padding: 0.35rem 0.7rem;
  border-radius: 999px;
  background: rgba(13, 63, 84, 0.08);
  color: #0d3f54;
  font-size: 0.8rem;
  font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}

.panel-card,
.endpoint-card {
  border: 1px solid rgba(13, 63, 84, 0.1);
  background: rgba(255, 255, 255, 0.8);
  backdrop-filter: blur(14px);
}

.panel-kicker {
  margin-bottom: 0.6rem;
  color: #a64f13;
  font-size: 0.78rem;
  font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}

.endpoint-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 0.9rem;
}

.endpoint-item {
  display: flex;
  align-items: center;
  gap: 0.8rem;
  padding: 0.9rem 1rem;
  border-radius: 16px;
  background: rgba(248, 250, 251, 0.95);
}

.method {
  min-width: 3.9rem;
  padding: 0.2rem 0.55rem;
  border-radius: 999px;
  font-size: 0.72rem;
  font-weight: 800;
  letter-spacing: 0.06em;
  text-align: center;
}

.get {
  background: #d9efe4;
  color: #145b39;
}

.post {
  background: #d9eaf6;
  color: #0b4f75;
}

.patch {
  background: #f8e6c9;
  color: #8a5200;
}
</style>
