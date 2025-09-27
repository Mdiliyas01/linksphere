import React from 'react'
import { Link } from 'react-router-dom'
import { useAuth } from '../contexts/AuthContext'
import { 
  Plus,
  Smartphone,
  Link as LinkIcon,
  BarChart3,
  CreditCard,
  Globe,
  Mail,
  Shield,
  Facebook,
  Twitter,
  Instagram,
  Linkedin,
  Star,
  Check,
  ArrowRight
} from 'lucide-react'

const Dashboard: React.FC = () => {
  const { user } = useAuth()

  const features = [
    {
      name: 'Mobile Optimization',
      description: 'Fully responsive design that works perfectly on all devices',
      icon: Smartphone,
      color: 'bg-blue-500'
    },
    {
      name: 'Unlimited Social Links',
      description: 'Add as many social media profiles and custom links as you need',
      icon: LinkIcon,
      color: 'bg-green-500'
    },
    {
      name: 'Analytics Dashboard',
      description: 'Track profile views, link clicks, and visitor insights',
      icon: BarChart3,
      color: 'bg-purple-500'
    },
    {
      name: 'Secure & Reliable',
      description: 'Enterprise-grade security with 99.9% uptime guarantee',
      icon: Shield,
      color: 'bg-orange-500'
    }
  ]

  const pricingPlans = [
    {
      name: 'Free',
      price: '$0',
      period: '/month',
      description: 'Perfect for getting started',
      features: ['1 Profile', 'Basic Analytics', '5 Social Links', 'Standard Support'],
      popular: false,
      color: 'border-gray-200'
    },
    {
      name: 'Basic',
      price: '$9',
      period: '/month',
      description: 'Great for personal use',
      features: ['Unlimited Profiles', 'Advanced Analytics', 'Unlimited Links', 'Priority Support', 'Custom Branding'],
      popular: true,
      color: 'border-primary-500'
    },
    {
      name: 'Pro',
      price: '$19',
      period: '/month',
      description: 'Perfect for professionals',
      features: ['Everything in Basic', 'Team Management', 'API Access', 'White-label Options', 'Advanced Integrations'],
      popular: false,
      color: 'border-gray-200'
    }
  ]

  return (
    <div className="space-y-8">
      {/* Hero Section */}
      <div className="bg-gradient-to-br from-blue-500 to-purple-600 rounded-lg shadow-lg p-6 sm:p-8 text-white">
        <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between">
          <div className="mb-6 sm:mb-0">
            <h1 className="text-2xl sm:text-3xl lg:text-4xl font-bold mb-3">
              Welcome back, {user?.full_name?.split(' ')[0]}! 👋
            </h1>
            <p className="text-blue-100 text-lg mb-4">
              Your LinkSphere profile is ready to connect you with the world.
            </p>
            <div className="flex items-center space-x-3">
              <span className="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-white bg-opacity-20">
                <CreditCard className="w-4 h-4 mr-2" />
                {user?.subscription_plan === 'free' ? 'Free Plan' : `${user?.subscription_plan} Plan`}
              </span>
              {user?.subscription_plan === 'free' && (
                <Link
                  to="/dashboard/account"
                  className="inline-flex items-center px-4 py-2 bg-white text-blue-600 rounded-lg font-medium hover:bg-gray-100 transition-colors"
                >
                  Upgrade Plan
                  <ArrowRight className="w-4 h-4 ml-2" />
                </Link>
              )}
            </div>
          </div>
          <div className="flex flex-col sm:flex-row space-y-3 sm:space-y-0 sm:space-x-3">
            <Link
              to="/dashboard/profile"
              className="btn-primary bg-white text-blue-600 hover:bg-gray-100 inline-flex items-center justify-center"
            >
              <Plus className="w-4 h-4 mr-2" />
              <span className="hidden sm:inline">Manage Profile</span>
              <span className="sm:hidden">Profile</span>
            </Link>
          </div>
        </div>
      </div>

      {/* Features Overview */}
      <div className="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
        <div className="text-center mb-8">
          <h2 className="text-2xl sm:text-3xl font-bold text-gray-900 mb-3">
            Everything you need to succeed online
          </h2>
          <p className="text-gray-600 text-lg max-w-3xl mx-auto">
            LinkSphere provides all the tools you need to create a professional online presence and grow your audience.
          </p>
        </div>
        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
          {features.map((feature) => {
            const Icon = feature.icon
            return (
              <div key={feature.name} className="text-center p-6 rounded-lg border border-gray-200 hover:border-gray-300 hover:shadow-md transition-all">
                <div className={`inline-flex p-3 rounded-lg ${feature.color} mb-4`}>
                  <Icon className="w-8 h-8 text-white" />
                </div>
                <h3 className="text-lg font-semibold text-gray-900 mb-2">{feature.name}</h3>
                <p className="text-gray-600 text-sm">{feature.description}</p>
              </div>
            )
          })}
        </div>
      </div>

      {/* Pricing Plan Preview */}
      <div className="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
        <div className="text-center mb-8">
          <h2 className="text-2xl sm:text-3xl font-bold text-gray-900 mb-3">
            Choose the perfect plan for you
          </h2>
          <p className="text-gray-600 text-lg">
            Start free and upgrade as you grow. All plans include our core features.
          </p>
        </div>
        <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
          {pricingPlans.map((plan) => (
            <div key={plan.name} className={`relative rounded-lg border-2 p-6 ${plan.color} ${plan.popular ? 'ring-2 ring-primary-500 ring-opacity-50' : ''}`}>
              {plan.popular && (
                <div className="absolute -top-3 left-1/2 transform -translate-x-1/2">
                  <span className="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-primary-500 text-white">
                    <Star className="w-3 h-3 mr-1" />
                    Most Popular
                  </span>
                </div>
              )}
              <div className="text-center">
                <h3 className="text-xl font-bold text-gray-900 mb-2">{plan.name}</h3>
                <div className="mb-4">
                  <span className="text-3xl font-bold text-gray-900">{plan.price}</span>
                  <span className="text-gray-600">{plan.period}</span>
                </div>
                <p className="text-gray-600 mb-6">{plan.description}</p>
                <ul className="space-y-3 mb-6 text-left">
                  {plan.features.map((feature) => (
                    <li key={feature} className="flex items-center">
                      <Check className="w-4 h-4 text-green-500 mr-3 flex-shrink-0" />
                      <span className="text-sm text-gray-700">{feature}</span>
                    </li>
                  ))}
                </ul>
                <Link
                  to="/dashboard/account"
                  className={`w-full inline-flex items-center justify-center px-4 py-2 rounded-lg font-medium transition-colors ${
                    plan.popular
                      ? 'bg-primary-500 text-white hover:bg-primary-600'
                      : 'bg-gray-100 text-gray-900 hover:bg-gray-200'
                  }`}
                >
                  {plan.name === 'Free' ? 'Current Plan' : 'Choose Plan'}
                </Link>
              </div>
            </div>
          ))}
        </div>
      </div>

      {/* Footer */}
      <div className="bg-gray-50 rounded-lg p-6">
        <div className="grid grid-cols-1 md:grid-cols-4 gap-8">
          <div>
            <h3 className="text-lg font-semibold text-gray-900 mb-4">LinkSphere</h3>
            <p className="text-gray-600 text-sm">
              The all-in-one platform for creating professional online profiles and growing your digital presence.
            </p>
          </div>
          
          <div>
            <h4 className="font-medium text-gray-900 mb-3">Contact</h4>
            <div className="space-y-2 text-sm text-gray-600">
              <div className="flex items-center">
                <Mail className="w-4 h-4 mr-2" />
                support@linksphere.com
              </div>
              <div className="flex items-center">
                <Globe className="w-4 h-4 mr-2" />
                linksphere.com
              </div>
            </div>
          </div>
          
          <div>
            <h4 className="font-medium text-gray-900 mb-3">Legal</h4>
            <div className="space-y-2 text-sm">
              <Link to="/terms" className="block text-gray-600 hover:text-gray-900">Terms of Service</Link>
              <Link to="/privacy" className="block text-gray-600 hover:text-gray-900">Privacy Policy</Link>
              <Link to="/cookies" className="block text-gray-600 hover:text-gray-900">Cookie Policy</Link>
            </div>
          </div>
          
          <div>
            <h4 className="font-medium text-gray-900 mb-3">Follow Us</h4>
            <div className="flex space-x-3">
              <a href="#" className="text-gray-400 hover:text-blue-600 transition-colors">
                <Facebook className="w-5 h-5" />
              </a>
              <a href="#" className="text-gray-400 hover:text-blue-400 transition-colors">
                <Twitter className="w-5 h-5" />
              </a>
              <a href="#" className="text-gray-400 hover:text-pink-600 transition-colors">
                <Instagram className="w-5 h-5" />
              </a>
              <a href="#" className="text-gray-400 hover:text-blue-700 transition-colors">
                <Linkedin className="w-5 h-5" />
              </a>
            </div>
          </div>
        </div>
        
        <div className="border-t border-gray-200 mt-8 pt-6 text-center">
          <p className="text-sm text-gray-600">
            © 2024 LinkSphere. All rights reserved.
          </p>
        </div>
      </div>
    </div>
  )
}

export default Dashboard
