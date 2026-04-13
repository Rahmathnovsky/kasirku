<template>
  <div class="login-page">
    <div class="login-bg">
      <div class="glow glow-1"></div>
      <div class="glow glow-2"></div>
      <div class="glow glow-3"></div>
    </div>

    <div class="login-container">
      <div class="login-card glass-card">
        <div class="login-header">
          <div class="login-logo">⚡</div>
          <h1 class="login-title">KasirKu</h1>
          <p class="login-subtitle">Smart POS System</p>
        </div>

        <form @submit.prevent="handleLogin" class="login-form">
          <div class="form-group">
            <label class="form-label">Email</label>
            <input
              type="email"
              class="form-input"
              v-model="email"
              placeholder="Masukkan email"
              required
              id="login-email"
            />
          </div>

          <div class="form-group">
            <label class="form-label">Password</label>
            <input
              type="password"
              class="form-input"
              v-model="password"
              placeholder="Masukkan password"
              required
              id="login-password"
            />
          </div>

          <div v-if="errorMsg" class="error-msg">{{ errorMsg }}</div>

          <button type="submit" class="btn btn-primary btn-lg w-full" id="login-submit">
            <span v-if="!loading">Masuk</span>
            <span v-else>Memproses...</span>
            <span>→</span>
          </button>
        </form>

        <div class="demo-accounts">
          <p class="demo-title">Demo Accounts</p>
          <div class="demo-list">
            <button v-for="demo in demoList" :key="demo.email" class="demo-item" @click="fillDemo(demo)">
              <span class="demo-role">{{ demo.role }}</span>
              <span class="demo-email">{{ demo.email }}</span>
            </button>
          </div>
        </div>
      </div>

      <p class="login-footer">© 2026 KasirKu — Smart POS System</p>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const router = useRouter()
const auth = useAuthStore()

const email = ref('')
const password = ref('')
const errorMsg = ref('')
const loading = ref(false)

const demoList = [
  { role: 'Owner', email: 'owner@kasirku.com' },
  { role: 'Manager', email: 'manager@kasirku.com' },
  { role: 'Kasir', email: 'kasir@kasirku.com' },
]

function fillDemo(demo) {
  email.value = demo.email
  password.value = 'password'
  errorMsg.value = ''
}

async function handleLogin() {
  loading.value = true
  errorMsg.value = ''
  
  // Simulate network delay
  await new Promise(r => setTimeout(r, 600))
  
  const result = await auth.login(email.value, password.value)
  loading.value = false
  
  if (result.success) {
    router.push('/')
  } else {
    errorMsg.value = result.message
  }
}
</script>

<style scoped>
.login-page {
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  background: var(--bg-primary);
  position: relative;
  overflow: hidden;
}

.login-bg {
  position: absolute;
  inset: 0;
  pointer-events: none;
}

.glow {
  position: absolute;
  border-radius: 50%;
  filter: blur(100px);
  opacity: 0.4;
}

.glow-1 {
  width: 400px; height: 400px;
  background: var(--primary);
  top: -100px; right: -100px;
  animation: float 8s ease-in-out infinite;
}

.glow-2 {
  width: 300px; height: 300px;
  background: var(--accent);
  bottom: -80px; left: -80px;
  animation: float 10s ease-in-out infinite reverse;
}

.glow-3 {
  width: 200px; height: 200px;
  background: #06B6D4;
  top: 50%; left: 50%;
  transform: translate(-50%, -50%);
  animation: float 12s ease-in-out infinite;
}

@keyframes float {
  0%, 100% { transform: translate(0, 0); }
  25% { transform: translate(30px, -30px); }
  50% { transform: translate(-20px, 20px); }
  75% { transform: translate(20px, 10px); }
}

.login-container {
  position: relative;
  z-index: 1;
  width: 100%;
  max-width: 420px;
  padding: 20px;
}

.login-card {
  padding: 40px 32px;
}

.login-header {
  text-align: center;
  margin-bottom: 32px;
}

.login-logo {
  font-size: 3rem;
  width: 72px;
  height: 72px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: var(--primary-light);
  border-radius: var(--radius-xl);
  margin: 0 auto 16px;
  box-shadow: var(--shadow-glow);
  animation: glow 3s ease-in-out infinite;
}

.login-title {
  font-size: 2rem;
  font-weight: 900;
  background: linear-gradient(135deg, var(--text-primary) 0%, var(--primary-hover) 100%);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
}

.login-subtitle {
  color: var(--text-muted);
  font-size: 0.875rem;
  margin-top: 4px;
}

.login-form {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.error-msg {
  padding: 10px 14px;
  background: var(--danger-light);
  border: 1px solid rgba(239, 68, 68, 0.3);
  border-radius: var(--radius-md);
  color: var(--danger);
  font-size: 0.8rem;
  text-align: center;
}

.demo-accounts {
  margin-top: 24px;
  padding-top: 24px;
  border-top: 1px solid var(--border-color);
}

.demo-title {
  font-size: 0.7rem;
  text-transform: uppercase;
  letter-spacing: 1px;
  color: var(--text-muted);
  text-align: center;
  margin-bottom: 12px;
}

.demo-list {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.demo-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 8px 12px;
  border-radius: var(--radius-sm);
  background: var(--bg-input);
  border: 1px solid transparent;
  transition: all var(--transition-fast);
  font-size: 0.8rem;
}

.demo-item:hover {
  border-color: var(--primary);
  background: var(--primary-light);
}

.demo-role {
  font-weight: 600;
  color: var(--primary-hover);
}

.demo-email {
  color: var(--text-muted);
}

.login-footer {
  text-align: center;
  font-size: 0.7rem;
  color: var(--text-muted);
  margin-top: 24px;
}
</style>
