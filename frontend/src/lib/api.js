import axios from 'axios'

const api = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL || import.meta.env.VITE_API_URL || '/api',
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
  },
})

// Add auth token to every request
api.interceptors.request.use((config) => {
  const token = localStorage.getItem('kasirku_token')
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

// Handle 401 (unauthenticated) responses globally
api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response?.status === 401) {
      localStorage.removeItem('kasirku_token')
      localStorage.removeItem('kasirku_user')
      window.location.href = '/login'
    }
    return Promise.reject(error)
  }
)

export default api
