import React, { useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { useForm } from 'react-hook-form'
import { Eye, EyeOff, Mail, Lock, ArrowLeft } from 'lucide-react'
import { useAuth } from '../contexts/AuthContext'
import toast from 'react-hot-toast'

interface LoginForm {
  email: string
  password: string
}

const Login: React.FC = () => {
  const [showPassword, setShowPassword] = useState(false)
  const [isLoading, setIsLoading] = useState(false)
  const { login } = useAuth()
  const navigate = useNavigate()

  const {
    register,
    handleSubmit,
    formState: { errors }
  } = useForm<LoginForm>()

  const onSubmit = async (data: LoginForm) => {
    setIsLoading(true)
    try {
      console.log('Attempting login with email:', data.email)
      await login(data.email, data.password)
      console.log('Login successful, redirecting to dashboard')
      toast.success('Login successful!')
      navigate('/dashboard')
    } catch (error: any) {
      console.error('Login error:', error)
      toast.error(error.message || 'Login failed')
    } finally {
      setIsLoading(false)
    }
  }


  return (
    <div className="min-h-screen bg-gray-900 relative overflow-hidden flex items-center justify-center px-4 py-12">
      {/* Abstract Geometric Shapes Background */}
      <div className="absolute inset-0 overflow-hidden pointer-events-none">
        {/* Top Right Cluster */}
        <div className="absolute top-20 right-20">
          <div className="w-32 h-32 bg-gray-800 rotate-45 transform"></div>
          <div className="w-24 h-24 bg-blue-600 rotate-12 transform -mt-16 ml-8"></div>
          <div className="w-16 h-16 bg-gray-700 rotate-45 transform mt-4 ml-16"></div>
        </div>
        
        {/* Top Left */}
        <div className="absolute top-32 left-20">
          <div className="w-20 h-20 bg-blue-500 rotate-45 transform"></div>
          <div className="w-12 h-12 bg-gray-700 rotate-12 transform -mt-8 ml-12"></div>
        </div>
        
        {/* Bottom Left */}
        <div className="absolute bottom-32 left-32">
          <div className="w-40 h-40 bg-blue-600 rotate-45 transform"></div>
          <div className="w-16 h-16 bg-gray-800 rotate-12 transform -mt-12 ml-20"></div>
        </div>
        
        {/* Bottom Right */}
        <div className="absolute bottom-20 right-32">
          <div className="w-28 h-28 bg-gray-700 rotate-45 transform"></div>
          <div className="w-20 h-20 bg-blue-500 rotate-12 transform -mt-16 ml-16"></div>
        </div>
        
        {/* Curved Lines */}
        <div className="absolute top-1/4 left-1/4 w-64 h-64 border border-blue-400/20 rounded-full"></div>
        <div className="absolute bottom-1/4 right-1/4 w-48 h-48 border border-blue-400/20 rounded-full"></div>
        
        {/* Dots Pattern */}
        <div className="absolute top-1/3 left-1/3 w-32 h-32">
          <div className="w-2 h-2 bg-white rounded-full absolute top-0 left-0"></div>
          <div className="w-2 h-2 bg-white rounded-full absolute top-8 left-8"></div>
          <div className="w-2 h-2 bg-white rounded-full absolute top-16 left-16"></div>
          <div className="w-2 h-2 bg-white rounded-full absolute top-24 left-24"></div>
        </div>
      </div>

      <div className="w-full max-w-md relative z-10">
        {/* Back to Home */}
        <div className="text-center mb-8">
          <Link 
            to="/" 
            className="inline-flex items-center text-gray-300 hover:text-white transition-colors mb-4"
          >
            <ArrowLeft className="w-4 h-4 mr-2" />
            Back to Home
          </Link>
          
          {/* Logo */}
          <div className="flex items-center justify-center mb-6">
            <div className="w-12 h-12 bg-blue-500 rounded-xl flex items-center justify-center">
              <span className="text-white font-bold text-2xl">L</span>
            </div>
            <span className="ml-3 text-3xl font-bold text-white">LinkSphere</span>
          </div>
          
          <h1 className="text-2xl font-bold text-white mb-2">Welcome back</h1>
          <p className="text-gray-300">Sign in to your account to continue</p>
        </div>

        {/* Login Form */}
        <div className="bg-gray-800 border border-gray-700 rounded-lg p-8 shadow-xl">
          <form onSubmit={handleSubmit(onSubmit)} className="space-y-6">
            {/* Email Field */}
            <div>
              <label htmlFor="email" className="block text-sm font-medium text-gray-200 mb-2">
                Email address
              </label>
              <div className="relative">
                <div className="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                  <Mail className="h-5 w-5 text-gray-400" />
                </div>
                <input
                  {...register('email', {
                    required: 'Email is required',
                    pattern: {
                      value: /^[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}$/i,
                      message: 'Invalid email address'
                    }
                  })}
                  type="email"
                  id="email"
                  className="w-full px-3 py-3 pl-10 bg-gray-700 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                  placeholder="Enter your email"
                />
              </div>
              {errors.email && (
                <p className="mt-1 text-sm text-red-400">{errors.email.message}</p>
              )}
            </div>

            {/* Password Field */}
            <div>
              <label htmlFor="password" className="block text-sm font-medium text-gray-200 mb-2">
                Password
              </label>
              <div className="relative">
                <div className="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                  <Lock className="h-5 w-5 text-gray-400" />
                </div>
                <input
                  {...register('password', {
                    required: 'Password is required',
                    minLength: {
                      value: 6,
                      message: 'Password must be at least 6 characters'
                    }
                  })}
                  type={showPassword ? 'text' : 'password'}
                  id="password"
                  className="w-full px-3 py-3 pl-10 pr-10 bg-gray-700 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                  placeholder="Enter your password"
                />
                <button
                  type="button"
                  className="absolute inset-y-0 right-0 pr-3 flex items-center"
                  onClick={() => setShowPassword(!showPassword)}
                >
                  {showPassword ? (
                    <EyeOff className="h-5 w-5 text-gray-400 hover:text-gray-300" />
                  ) : (
                    <Eye className="h-5 w-5 text-gray-400 hover:text-gray-300" />
                  )}
                </button>
              </div>
              {errors.password && (
                <p className="mt-1 text-sm text-red-400">{errors.password.message}</p>
              )}
            </div>

            {/* Forgot Password */}
            <div className="flex items-center justify-between">
              <div className="flex items-center">
                <input
                  id="remember-me"
                  name="remember-me"
                  type="checkbox"
                  className="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-600 rounded bg-gray-700"
                />
                <label htmlFor="remember-me" className="ml-2 block text-sm text-gray-200">
                  Remember me
                </label>
              </div>
              <Link
                to="/forgot-password"
                className="text-sm text-blue-400 hover:text-blue-300 transition-colors"
              >
                Forgot password?
              </Link>
            </div>

            {/* Submit Button */}
            <button
              type="submit"
              disabled={isLoading}
              className="w-full bg-blue-600 hover:bg-blue-700 text-white py-3 px-4 rounded-lg font-medium transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
            >
              {isLoading ? 'Signing in...' : 'Sign in'}
            </button>
          </form>

          {/* Sign Up Link */}
          <div className="mt-6 text-center">
            <p className="text-sm text-gray-300">
              Don't have an account?{' '}
              <Link
                to="/register"
                className="font-medium text-blue-400 hover:text-blue-300 transition-colors"
              >
                Sign up for free
              </Link>
            </p>
          </div>
        </div>
      </div>
    </div>
  )
}

export default Login
