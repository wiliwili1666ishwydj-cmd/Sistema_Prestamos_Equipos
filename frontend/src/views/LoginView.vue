<script setup>
import { ref, reactive } from 'vue'
import { useRouter } from 'vue-router'
import { useAuth } from '../stores/auth'
import { Monitor, Eye, EyeOff, ShieldCheck, ArrowRight } from 'lucide-vue-next'

const auth = useAuth()
const router = useRouter()
const form = reactive({ usuario: '', contrasena: '' })
const show = ref(false)
const busy = ref(false)
const error = ref('')

async function submit() {
  if (busy.value) return
  busy.value = true
  error.value = ''
  try {
    await auth.entrar(form)
    router.push('/')
  } catch (e) {
    error.value = e.message
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <div class="login-page">
    <section class="login-intro">
      <div class="login-brand">
        <Monitor :size="36" /> Préstamos tecnológicos
      </div>
      <div>
        <span class="eyebrow">GESTIÓN INSTITUCIONAL</span>
        <h1>Los equipos correctos.<br />En las manos correctas.</h1>
        <p>Solicita, administra y da seguimiento al equipo tecnológico desde un solo lugar.</p>
        <div class="login-features">
          <span><ShieldCheck :size="18" /> Acceso por roles</span>
          <span><Monitor :size="18" /> Inventario actualizado</span>
        </div>
      </div>
      <small>Control y trazabilidad en cada préstamo.</small>
    </section>

    <section class="login-form-panel">
      <form @submit.prevent="submit" class="login-form">
        <span class="eyebrow text-primary">BIENVENIDO</span>
        <h2>Inicia sesión</h2>
        <p class="text-secondary mb-4">Ingresa tus credenciales para continuar.</p>
        <div v-if="error" class="alert alert-danger" role="alert">{{ error }}</div>

        <label for="usuario" class="form-label">Nombre de usuario</label>
        <input
          id="usuario"
          v-model.trim="form.usuario"
          class="form-control mb-3"
          autocomplete="username"
          required
          maxlength="50"
          autofocus
        />

        <label for="contrasena" class="form-label">Contraseña</label>
        <div class="input-group mb-4">
          <input
            id="contrasena"
            v-model="form.contrasena"
            :type="show ? 'text' : 'password'"
            autocomplete="current-password"
            class="form-control"
            required
          />
          <button
            type="button"
            class="btn btn-outline-secondary"
            :aria-label="show ? 'Ocultar contraseña' : 'Mostrar contraseña'"
            @click="show = !show"
          >
            <component :is="show ? EyeOff : Eye" :size="18" />
          </button>
        </div>

        <button type="submit" class="btn btn-primary w-100 py-3" :disabled="busy">
          <span v-if="busy" class="spinner-border spinner-border-sm me-2"></span>
          {{ busy ? 'Comprobando acceso…' : 'Entrar al sistema' }}
          <ArrowRight v-if="!busy" :size="18" class="ms-2" />
        </button>

        <p class="login-note">
          Tu acceso y las operaciones disponibles dependen del rol asignado por la institución.
        </p>
      </form>
    </section>
  </div>
</template>
