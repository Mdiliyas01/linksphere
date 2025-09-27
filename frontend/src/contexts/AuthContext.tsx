import React, { createContext, useContext, useState, useEffect, ReactNode } from 'react'
import { api, baseURL } from '../services/api'
import axios from 'axios'

interface User {
  id: number
  username: string
  email: string
  full_name: string
  role: string
  subscription_plan: string
  bio?: string
  avatar?: string
}

interface AuthContextType {
  user: User | null
  token: string | null
  login: (email: string, password: string) => Promise<void>
  register: (userData: RegisterData) => Promise<void>
  logout: () => void
  loading: boolean
}

interface RegisterData {
  username: string
  email: string
  password: string
  full_name: string
}

const AuthContext = createContext<AuthContextType | undefined>(undefined)

export const useAuth = () => {
  const context = useContext(AuthContext)
  if (context === undefined) {
    throw new Error('useAuth must be used within an AuthProvider')
  }
  return context
}

export const AuthProvider: React.FC<{ children: ReactNode }> = ({ children }) => {
  const [user, setUser] = useState<User | null>(null)
  const [token, setToken] = useState<string | null>(localStorage.getItem('token'))
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    const initializeAuth = async () => {
      if (token) {
        try {
          api.defaults.headers.common['Authorization'] = `Bearer ${token}`
          const response = await api.get('/auth/me')
          if (response.data.status === 'success') {
            setUser(response.data.data)
          } else {
            localStorage.removeItem('token')
            setToken(null)
          }
        } catch (error) {
          localStorage.removeItem('token')
          setToken(null)
        }
      }
      setLoading(false)
    }

    initializeAuth()
  }, [token])

  const login = async (email: string, password: string) => {
    console.log('enter here')
    try {
      console.log('AuthContext: Making login API call to:', api.defaults.baseURL + '/auth/login')
      const response = await axios.post('https://qr.dzyte.com/backend/auth/login', { email, password })
      console.log('AuthContext: Login response:', response.data)
      
      const { token: newToken, user: userData } = response.data
      
      localStorage.setItem('token', newToken)
      setToken(newToken)
      setUser(userData)
      
      api.defaults.headers.common['Authorization'] = `Bearer ${newToken}`
      console.log('AuthContext: User set, token stored:', userData)
    } catch (error: any) {
      console.error('AuthContext: Login error:', error)
      throw new Error(error.response?.data?.error || 'Login failed')
    }
  }

  const register = async (userData: RegisterData) => {
    try {
        const response = await api.post('/auth/register', userData)
      // Don't automatically log in the user after registration
      // Just return success - user will need to log in manually
      return response.data
    } catch (error: any) {
      throw new Error(error.response?.data?.error || 'Registration failed')
    }
  }

  const logout = () => {
    localStorage.removeItem('token')
    setToken(null)
    setUser(null)
    delete api.defaults.headers.common['Authorization']
  }

  const value: AuthContextType = {
    user,
    token,
    login,
    register,
    logout,
    loading
  }

  return (
    <AuthContext.Provider value={value}>
      {children}
    </AuthContext.Provider>
  )
}
