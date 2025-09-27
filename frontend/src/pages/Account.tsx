import React, { useState, useEffect } from 'react'
import { useAuth } from '../contexts/AuthContext'
import { api } from '../services/api'
import { 
  CreditCard, 
  Settings, 
  Shield, 
  Bell, 
  User, 
  Eye, 
  EyeOff, 
  Download, 
  Trash2, 
  PowerOff,
  Save,
  Edit,
  Check,
  X,
  AlertTriangle,
  Lock,
  Mail,
  Calendar,
  DollarSign
} from 'lucide-react'

const Account: React.FC = () => {
  const { user, logout } = useAuth()
  const [activeTab, setActiveTab] = useState('profile-settings')
  const [isLoading, setIsLoading] = useState(false)
  const [message, setMessage] = useState('')
  const [messageType, setMessageType] = useState<'success' | 'error'>('success')
  const [showPasswordModal, setShowPasswordModal] = useState(false)
  const [showDeleteModal, setShowDeleteModal] = useState(false)
  const [showDeactivateModal, setShowDeactivateModal] = useState(false)

  // Profile Settings State
  const [profileData, setProfileData] = useState({
    full_name: user?.full_name || '',
    username: user?.username || '',
    email: user?.email || ''
  })

  // Password Change State
  const [passwordData, setPasswordData] = useState({
    current_password: '',
    new_password: '',
    confirm_password: ''
  })

  // Subscription State
  const [selectedPlan, setSelectedPlan] = useState(user?.subscription_plan || 'free')
  const [autoRenew, setAutoRenew] = useState(true)
  const [billingHistory, setBillingHistory] = useState([])

  // Profile Visibility State
  const [isProfilePublic, setIsProfilePublic] = useState(true)

  // Account Lifecycle State
  const [deactivationReason, setDeactivationReason] = useState('')
  const [deleteConfirmation, setDeleteConfirmation] = useState('')

  const tabs = [
    { id: 'profile-settings', name: 'Profile Settings', icon: User },
    { id: 'subscription-billing', name: 'Subscription & Billing', icon: CreditCard },
    { id: 'profile-visibility', name: 'Profile Visibility', icon: Eye },
    { id: 'account-lifecycle', name: 'Account Lifecycle', icon: Shield }
  ]

  const plans = [
    {
      name: "Free",
      price: "$0",
      period: "/month",
      current: user?.subscription_plan === 'free',
      features: [
        "1 Profile",
        "Basic Analytics",
        "Standard Themes",
        "Email Support"
      ]
    },
    {
      name: "Basic",
      price: "$9",
      period: "/month",
      current: user?.subscription_plan === 'basic',
      features: [
        "5 Profiles",
        "Advanced Analytics",
        "Custom Themes",
        "Priority Support",
        "QR Code Generation",
        "Team Access (2 members)"
      ]
    },
    {
      name: "Premium",
      price: "$19",
      period: "/month",
      current: user?.subscription_plan === 'premium',
      features: [
        "Unlimited Profiles",
        "Premium Analytics",
        "Custom CSS",
        "24/7 Support",
        "Advanced QR Codes",
        "Team Access (10 members)",
        "API Access",
        "White-label Options"
      ]
    }
  ]

  const [invoices, setInvoices] = useState<any[]>([])

  useEffect(() => {
    fetchAccountData()
    fetchBillingHistory()
  }, [])

  const fetchAccountData = async () => {
    try {
      const response = await api.get('/account/info')
      if (response.data.status === 'success') {
        setProfileData({
          full_name: response.data.data.full_name || '',
          username: response.data.data.username || '',
          email: response.data.data.email || ''
        })
        setIsProfilePublic(response.data.data.profile_public !== undefined ? response.data.data.profile_public : true)
        setAutoRenew(response.data.data.auto_renew !== undefined ? response.data.data.auto_renew : true)
      }
    } catch (error) {
      console.error('Error fetching account data:', error)
    }
  }

  const fetchBillingHistory = async () => {
    try {
      const response = await api.get('/account/billing-history')
      if (response.data.status === 'success') {
        setInvoices(response.data.data || [])
      }
    } catch (error) {
      console.error('Error fetching billing history:', error)
    }
  }

  const handleProfileUpdate = async () => {
    setIsLoading(true)
    try {
      const response = await api.post('/account/profile-settings', profileData)
      if (response.data.status === 'success') {
        setMessage('Profile settings updated successfully!')
        setMessageType('success')
      }
    } catch (error: any) {
      setMessage(error.response?.data?.error || 'Error updating profile settings')
      setMessageType('error')
    } finally {
      setIsLoading(false)
    }
  }

  const handlePasswordChange = async () => {
    if (passwordData.new_password !== passwordData.confirm_password) {
      setMessage('New passwords do not match')
      setMessageType('error')
      return
    }

    if (passwordData.new_password.length < 8) {
      setMessage('New password must be at least 8 characters long')
      setMessageType('error')
      return
    }

    setIsLoading(true)
    try {
      const response = await api.post('/account/password', {
        current_password: passwordData.current_password,
        new_password: passwordData.new_password
      })

      if (response.data.status === 'success') {
        setMessage('Password updated successfully!')
        setMessageType('success')
        setShowPasswordModal(false)
        setPasswordData({ current_password: '', new_password: '', confirm_password: '' })
      }
    } catch (error: any) {
      setMessage(error.response?.data?.error || 'Error updating password')
      setMessageType('error')
    } finally {
      setIsLoading(false)
    }
  }

  const handlePlanChange = async (plan: string) => {
    setIsLoading(true)
    try {
      const token = localStorage.getItem('token')
      const response = await fetch('http://localhost/linksphere/backend/api/account/subscription', {
        method: 'POST',
        headers: {
          'Authorization': `Bearer ${token}`,
          'Content-Type': 'application/json'
        },
        body: JSON.stringify({ plan })
      })

      if (response.ok) {
        const data = await response.json()
        if (data.status === 'success') {
          setSelectedPlan(plan)
          setMessage('Subscription plan updated successfully!')
          setMessageType('success')
        }
      } else {
        const errorData = await response.json()
        setMessage(errorData.error || 'Failed to update subscription plan')
        setMessageType('error')
      }
    } catch (error) {
      setMessage('Error updating subscription plan')
      setMessageType('error')
    } finally {
      setIsLoading(false)
    }
  }

  const handleAutoRenewToggle = async () => {
    setIsLoading(true)
    try {
      const token = localStorage.getItem('token')
      const response = await fetch('http://localhost/linksphere/backend/api/account/auto-renew', {
        method: 'POST',
        headers: {
          'Authorization': `Bearer ${token}`,
          'Content-Type': 'application/json'
        },
        body: JSON.stringify({ auto_renew: !autoRenew })
      })

      if (response.ok) {
        const data = await response.json()
        if (data.status === 'success') {
          setAutoRenew(!autoRenew)
          setMessage('Auto-renew setting updated successfully!')
          setMessageType('success')
        }
      } else {
        const errorData = await response.json()
        setMessage(errorData.error || 'Failed to update auto-renew setting')
        setMessageType('error')
      }
    } catch (error) {
      setMessage('Error updating auto-renew setting')
      setMessageType('error')
    } finally {
      setIsLoading(false)
    }
  }

  const handleProfileVisibilityToggle = async () => {
    setIsLoading(true)
    try {
      const token = localStorage.getItem('token')
      const response = await fetch('http://localhost/linksphere/backend/api/account/profile-visibility', {
        method: 'POST',
        headers: {
          'Authorization': `Bearer ${token}`,
          'Content-Type': 'application/json'
        },
        body: JSON.stringify({ is_public: !isProfilePublic })
      })

      if (response.ok) {
        const data = await response.json()
        if (data.status === 'success') {
          setIsProfilePublic(!isProfilePublic)
          setMessage('Profile visibility updated successfully!')
          setMessageType('success')
        }
      } else {
        const errorData = await response.json()
        setMessage(errorData.error || 'Failed to update profile visibility')
        setMessageType('error')
      }
    } catch (error) {
      setMessage('Error updating profile visibility')
      setMessageType('error')
    } finally {
      setIsLoading(false)
    }
  }

  const handleDownloadInvoice = async (invoiceId: number) => {
    try {
      setIsLoading(true)
      const token = localStorage.getItem('token')
      
      // Create a new window/tab for the download
      const downloadUrl = `http://localhost/linksphere/backend/api/account/download-invoice?invoice_id=${invoiceId}&authorization=Bearer ${token}`
      window.open(downloadUrl, '_blank')
      
      setMessage('Invoice download started!')
      setMessageType('success')
    } catch (error) {
      setMessage('Error downloading invoice')
      setMessageType('error')
    } finally {
      setIsLoading(false)
    }
  }

  const handleAccountDeactivation = async () => {
    if (!deactivationReason.trim()) {
      setMessage('Please provide a reason for deactivation')
      setMessageType('error')
      return
    }

    setIsLoading(true)
    try {
      const token = localStorage.getItem('token')
      const response = await fetch('http://localhost/linksphere/backend/api/account/deactivate', {
        method: 'POST',
        headers: {
          'Authorization': `Bearer ${token}`,
          'Content-Type': 'application/json'
        },
        body: JSON.stringify({ reason: deactivationReason })
      })

      if (response.ok) {
        const data = await response.json()
        if (data.status === 'success') {
          setMessage('Account deactivated successfully!')
          setMessageType('success')
          setShowDeactivateModal(false)
          setDeactivationReason('')
          // Logout user after deactivation
          setTimeout(() => logout(), 2000)
        }
      } else {
        const errorData = await response.json()
        setMessage(errorData.error || 'Failed to deactivate account')
        setMessageType('error')
      }
    } catch (error) {
      setMessage('Error deactivating account')
      setMessageType('error')
    } finally {
      setIsLoading(false)
    }
  }

  const handleAccountDeletion = async () => {
    if (deleteConfirmation !== 'DELETE') {
      setMessage('Please type DELETE to confirm account deletion')
      setMessageType('error')
      return
    }

    setIsLoading(true)
    try {
      const token = localStorage.getItem('token')
      const response = await fetch('http://localhost/linksphere/backend/api/account/delete', {
        method: 'POST',
        headers: {
          'Authorization': `Bearer ${token}`,
          'Content-Type': 'application/json'
        },
        body: JSON.stringify({ confirmation: deleteConfirmation })
      })

      if (response.ok) {
        const data = await response.json()
        if (data.status === 'success') {
          setMessage('Account deleted successfully!')
          setMessageType('success')
          setShowDeleteModal(false)
          setDeleteConfirmation('')
          // Logout user after deletion
          setTimeout(() => logout(), 2000)
        }
      } else {
        const errorData = await response.json()
        setMessage(errorData.error || 'Failed to delete account')
        setMessageType('error')
      }
    } catch (error) {
      setMessage('Error deleting account')
      setMessageType('error')
    } finally {
      setIsLoading(false)
    }
  }

  return (
    <div className="container-responsive space-responsive">
      {/* Header */}
      <div className="bg-white rounded-lg shadow-sm border border-gray-200 padding-responsive">
        <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between space-y-4 sm:space-y-0">
          <div>
            <h1 className="text-xl sm:text-2xl font-bold text-gray-900">Account Settings</h1>
            <p className="text-gray-600 mt-1 text-sm sm:text-base">
              Manage your profile, subscription, and account preferences
            </p>
          </div>
        </div>
      </div>

      {/* Message Display */}
      {message && (
        <div className={`p-4 rounded-lg ${
          messageType === 'success' ? 'bg-green-50 text-green-800 border border-green-200' : 'bg-red-50 text-red-800 border border-red-200'
        }`}>
          {message}
        </div>
      )}

      {/* Tabs */}
      <div className="bg-white rounded-lg shadow-sm border border-gray-200">
        <div className="border-b border-gray-200">
          <nav className="-mb-px flex tab-nav-responsive px-4 sm:px-6 overflow-x-auto">
            {tabs.map((tab) => {
              const Icon = tab.icon
              return (
                <button
                  key={tab.id}
                  onClick={() => setActiveTab(tab.id)}
                  className={`tab-button-responsive border-b-2 font-medium whitespace-nowrap flex items-center ${
                    activeTab === tab.id
                      ? 'border-primary-500 text-primary-600'
                      : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'
                  }`}
                >
                  <Icon className="w-4 h-4 mr-2" />
                  {tab.name}
                </button>
              )
            })}
          </nav>
        </div>

        <div className="padding-responsive">
          {/* Profile Settings Tab */}
          {activeTab === 'profile-settings' && (
            <div className="space-responsive">
              <h3 className="text-lg font-medium text-gray-900">Profile Settings</h3>
              <div className="form-grid-responsive">
                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Full Name
                  </label>
                  <input
                    type="text"
                    value={profileData.full_name}
                    onChange={(e) => setProfileData(prev => ({ ...prev, full_name: e.target.value }))}
                    className="input-field input-responsive"
                    placeholder="Enter your full name"
                  />
                </div>
                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Username
                  </label>
                  <input
                    type="text"
                    value={profileData.username}
                    onChange={(e) => setProfileData(prev => ({ ...prev, username: e.target.value }))}
                    className="input-field input-responsive"
                    placeholder="Choose a username"
                  />
                </div>
                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Email Address
                  </label>
                  <div className="relative">
                    <input
                      type="email"
                      value={profileData.email}
                      onChange={(e) => setProfileData(prev => ({ ...prev, email: e.target.value }))}
                      className="input-field input-responsive pr-10"
                      placeholder="Enter your email"
                    />
                    <Mail className="w-4 h-4 text-gray-400 absolute right-3 top-1/2 transform -translate-y-1/2" />
                  </div>
                  <p className="text-xs text-gray-500 mt-1">
                    Changing your email will require re-verification
                  </p>
                </div>
                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Password
                  </label>
                  <button
                    onClick={() => setShowPasswordModal(true)}
                    className="btn-outline button-responsive w-full"
                  >
                    <Lock className="w-4 h-4 mr-2" />
                    Change Password
                  </button>
                </div>
              </div>
              <div className="flex justify-end">
                <button 
                  onClick={handleProfileUpdate}
                  disabled={isLoading}
                  className="btn-primary inline-flex items-center justify-center button-responsive w-full sm:w-auto"
                >
                  <Save className="w-4 h-4 mr-2" />
                  {isLoading ? 'Saving...' : 'Save Changes'}
                </button>
              </div>
            </div>
          )}

          {/* Subscription & Billing Tab */}
          {activeTab === 'subscription-billing' && (
            <div className="space-responsive">
              <div>
                <h3 className="text-lg font-medium text-gray-900 mb-4">Current Plan</h3>
                <div className="bg-primary-50 border border-primary-200 rounded-lg p-4">
                  <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between space-y-3 sm:space-y-0">
                    <div>
                      <p className="text-sm font-medium text-primary-800">
                        {user?.subscription_plan ? user.subscription_plan.charAt(0).toUpperCase() + user.subscription_plan.slice(1) : 'Free'} Plan
                      </p>
                      <p className="text-sm text-primary-600">
                        {user?.subscription_plan === 'free' 
                          ? 'Basic features included' 
                          : 'Premium features unlocked'
                        }
                      </p>
                    </div>
                    {user?.subscription_plan !== 'free' && (
                      <button className="btn-outline text-sm button-responsive">
                        Manage Billing
                      </button>
                    )}
                  </div>
                </div>
              </div>

              <div>
                <h3 className="text-lg font-medium text-gray-900 mb-4">Available Plans</h3>
                <div className="grid-responsive">
                  {plans.map((plan) => (
                    <div key={plan.name} className={`border rounded-lg p-4 sm:p-6 ${
                      plan.current ? 'border-primary-500 bg-primary-50' : 'border-gray-200'
                    }`}>
                      <div className="text-center">
                        <h4 className="text-lg font-semibold text-gray-900 mb-2">{plan.name}</h4>
                        <div className="mb-4">
                          <span className="text-2xl sm:text-3xl font-bold text-gray-900">{plan.price}</span>
                          <span className="text-gray-600">{plan.period}</span>
                        </div>
                        <ul className="text-left space-y-2 mb-6">
                          {plan.features.map((feature, index) => (
                            <li key={index} className="flex items-center text-sm text-gray-600">
                              <Check className="w-2 h-2 text-green-500 mr-2 flex-shrink-0" />
                              {feature}
                            </li>
                          ))}
                        </ul>
                        <button 
                          onClick={() => handlePlanChange(plan.name.toLowerCase())}
                          disabled={plan.current || isLoading}
                          className={`w-full button-responsive rounded-lg font-medium transition-colors ${
                            plan.current
                              ? 'bg-primary-600 text-white cursor-default'
                              : 'bg-gray-200 hover:bg-gray-300 text-gray-900'
                          }`}
                        >
                          {plan.current ? 'Current Plan' : 'Upgrade'}
                        </button>
                      </div>
                    </div>
                  ))}
                </div>
              </div>

              <div className="border-t pt-6">
                <h4 className="font-medium text-gray-900 mb-4">Billing Settings</h4>
                <div className="space-y-4">
                  <div className="flex items-center justify-between p-4 border border-gray-200 rounded-lg">
                    <div>
                      <h5 className="font-medium text-gray-900">Auto-Renew</h5>
                      <p className="text-sm text-gray-600">Automatically renew your subscription</p>
                    </div>
                    <label className="relative inline-flex items-center cursor-pointer">
                      <input 
                        type="checkbox" 
                        className="sr-only peer" 
                        checked={autoRenew}
                        onChange={handleAutoRenewToggle}
                      />
                      <div className="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-primary-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary-600"></div>
                    </label>
                  </div>
                </div>
              </div>

              <div className="border-t pt-6">
                <h4 className="font-medium text-gray-900 mb-4">Billing History</h4>
                <div className="space-y-3">
                  {invoices.map((invoice) => (
                    <div key={invoice.id} className="flex items-center justify-between p-4 border border-gray-200 rounded-lg">
                      <div className="flex items-center space-x-4">
                        <div className="p-2 bg-gray-100 rounded-lg">
                          <DollarSign className="w-4 h-4 text-gray-600" />
                        </div>
                        <div>
                          <p className="font-medium text-gray-900">{invoice.invoice_number}</p>
                          <p className="text-sm text-gray-600">{invoice.plan_name} Plan - {new Date(invoice.created_at).toLocaleDateString()}</p>
                        </div>
                      </div>
                      <div className="flex items-center space-x-3">
                        <span className={`px-2 py-1 rounded-full text-xs font-medium ${
                          invoice.payment_status === 'completed' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800'
                        }`}>
                          {invoice.payment_status === 'completed' ? 'Paid' : invoice.payment_status}
                        </span>
                        <button 
                          onClick={() => handleDownloadInvoice(invoice.id)}
                          disabled={isLoading}
                          className="btn-outline button-responsive"
                        >
                          <Download className="w-4 h-4 mr-2" />
                          {isLoading ? 'Downloading...' : 'Download'}
                        </button>
                      </div>
                    </div>
                  ))}
                </div>
              </div>
            </div>
          )}

          {/* Profile Visibility Tab */}
          {activeTab === 'profile-visibility' && (
            <div className="space-responsive">
              <h3 className="text-lg font-medium text-gray-900">Profile Visibility Settings</h3>
              <div className="space-y-6">
                <div className="bg-gray-50 rounded-lg p-6">
                  <div className="flex items-center justify-between">
                    <div className="flex items-center space-x-3">
                      {isProfilePublic ? <Eye className="w-5 h-5 text-green-600" /> : <EyeOff className="w-5 h-5 text-gray-600" />}
                      <div>
                        <h4 className="font-medium text-gray-900">Public Profile</h4>
                        <p className="text-sm text-gray-600">
                          {isProfilePublic 
                            ? 'Your profile is visible to everyone on the internet' 
                            : 'Your profile is private and only visible to you'
                          }
                        </p>
                      </div>
                    </div>
                    <label className="relative inline-flex items-center cursor-pointer">
                      <input 
                        type="checkbox" 
                        className="sr-only peer" 
                        checked={isProfilePublic}
                        onChange={handleProfileVisibilityToggle}
                      />
                      <div className="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-primary-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary-600"></div>
                    </label>
                  </div>
                </div>

                <div className="bg-blue-50 border border-blue-200 rounded-lg p-4">
                  <div className="flex items-start space-x-3">
                    <AlertTriangle className="w-5 h-5 text-blue-600 mt-0.5 flex-shrink-0" />
                    <div>
                      <h5 className="font-medium text-blue-900">Privacy Notice</h5>
                      <p className="text-sm text-blue-700 mt-1">
                        When your profile is public, anyone can view your profile information, social links, and bio. 
                        Private profiles are only visible to you and your team members.
                      </p>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          )}

          {/* Account Lifecycle Tab */}
          {activeTab === 'account-lifecycle' && (
            <div className="space-responsive">
              <h3 className="text-lg font-medium text-gray-900">Account Lifecycle Management</h3>
              <div className="space-y-6">
                <div className="bg-yellow-50 border border-yellow-200 rounded-lg p-6">
                  <div className="flex items-start space-x-3">
                    <PowerOff className="w-5 h-5 text-yellow-600 mt-0.5 flex-shrink-0" />
                    <div>
                      <h4 className="font-medium text-yellow-900">Deactivate Account</h4>
                      <p className="text-sm text-yellow-700 mt-1">
                        Temporarily disable your account. Your data will be preserved but hidden from other users. 
                        You can reactivate your account at any time by logging in.
                      </p>
                      <button 
                        onClick={() => setShowDeactivateModal(true)}
                        className="btn-outline mt-3 button-responsive"
                      >
                        Deactivate Account
                      </button>
                    </div>
                  </div>
                </div>

                <div className="bg-red-50 border border-red-200 rounded-lg p-6">
                  <div className="flex items-start space-x-3">
                    <Trash2 className="w-5 h-5 text-red-600 mt-0.5 flex-shrink-0" />
                    <div>
                      <h4 className="font-medium text-red-900">Delete Account</h4>
                      <p className="text-sm text-red-700 mt-1">
                        Permanently remove your account and all associated data. This action cannot be undone. 
                        Please ensure you have backed up any important information.
                      </p>
                      <button 
                        onClick={() => setShowDeleteModal(true)}
                        className="btn-outline border-red-300 text-red-700 hover:bg-red-50 mt-3 button-responsive"
                      >
                        Delete Account
                      </button>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          )}
        </div>
      </div>

      {/* Password Change Modal */}
      {showPasswordModal && (
        <div className="fixed inset-0 z-50 overflow-y-auto">
          <div className="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div className="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" onClick={() => setShowPasswordModal(false)} />
            <div className="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full">
              <div className="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                <div className="flex items-center justify-between mb-4">
                  <h3 className="text-lg font-medium text-gray-900">Change Password</h3>
                  <button
                    onClick={() => setShowPasswordModal(false)}
                    className="text-gray-400 hover:text-gray-600"
                  >
                    <X className="w-6 h-6" />
                  </button>
                </div>
                <div className="space-y-4">
                  <div>
                    <label className="block text-sm font-medium text-gray-700 mb-2">
                      Current Password
                    </label>
                    <input
                      type="password"
                      value={passwordData.current_password}
                      onChange={(e) => setPasswordData(prev => ({ ...prev, current_password: e.target.value }))}
                      className="input-field input-responsive"
                      placeholder="Enter current password"
                    />
                  </div>
                  <div>
                    <label className="block text-sm font-medium text-gray-700 mb-2">
                      New Password
                    </label>
                    <input
                      type="password"
                      value={passwordData.new_password}
                      onChange={(e) => setPasswordData(prev => ({ ...prev, new_password: e.target.value }))}
                      className="input-field input-responsive"
                      placeholder="Enter new password"
                    />
                  </div>
                  <div>
                    <label className="block text-sm font-medium text-gray-700 mb-2">
                      Confirm New Password
                    </label>
                    <input
                      type="password"
                      value={passwordData.confirm_password}
                      onChange={(e) => setPasswordData(prev => ({ ...prev, confirm_password: e.target.value }))}
                      className="input-field input-responsive"
                      placeholder="Confirm new password"
                    />
                  </div>
                </div>
                <div className="flex justify-end space-x-3 mt-6">
                  <button
                    onClick={() => setShowPasswordModal(false)}
                    className="btn-outline button-responsive"
                  >
                    Cancel
                  </button>
                  <button
                    onClick={handlePasswordChange}
                    disabled={isLoading}
                    className="btn-primary button-responsive"
                  >
                    {isLoading ? 'Updating...' : 'Update Password'}
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>
      )}

      {/* Account Deactivation Modal */}
      {showDeactivateModal && (
        <div className="fixed inset-0 z-50 overflow-y-auto">
          <div className="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div className="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" onClick={() => setShowDeactivateModal(false)} />
            <div className="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full">
              <div className="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                <div className="flex items-center justify-between mb-4">
                  <h3 className="text-lg font-medium text-gray-900">Deactivate Account</h3>
                  <button
                    onClick={() => setShowDeactivateModal(false)}
                    className="text-gray-400 hover:text-gray-600"
                  >
                    <X className="w-6 h-6" />
                  </button>
                </div>
                <div className="space-y-4">
                  <div className="bg-yellow-50 border border-yellow-200 rounded-lg p-3">
                    <p className="text-sm text-yellow-800">
                      Your account will be temporarily disabled. You can reactivate it by logging in again.
                    </p>
                  </div>
                  <div>
                    <label className="block text-sm font-medium text-gray-700 mb-2">
                      Reason for Deactivation
                    </label>
                    <textarea
                      value={deactivationReason}
                      onChange={(e) => setDeactivationReason(e.target.value)}
                      rows={3}
                      className="input-field input-responsive"
                      placeholder="Please tell us why you're deactivating your account..."
                    />
                  </div>
                </div>
                <div className="flex justify-end space-x-3 mt-6">
                  <button
                    onClick={() => setShowDeactivateModal(false)}
                    className="btn-outline button-responsive"
                  >
                    Cancel
                  </button>
                  <button
                    onClick={handleAccountDeactivation}
                    disabled={isLoading}
                    className="btn-outline border-yellow-300 text-yellow-700 hover:bg-yellow-50 button-responsive"
                  >
                    {isLoading ? 'Deactivating...' : 'Deactivate Account'}
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>
      )}

      {/* Account Deletion Modal */}
      {showDeleteModal && (
        <div className="fixed inset-0 z-50 overflow-y-auto">
          <div className="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div className="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" onClick={() => setShowDeleteModal(false)} />
            <div className="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full">
              <div className="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                <div className="flex items-center justify-between mb-4">
                  <h3 className="text-lg font-medium text-gray-900">Delete Account</h3>
                  <button
                    onClick={() => setShowDeleteModal(false)}
                    className="text-gray-400 hover:text-gray-600"
                  >
                    <X className="w-6 h-6" />
                  </button>
                </div>
                <div className="space-y-4">
                  <div className="bg-red-50 border border-red-200 rounded-lg p-3">
                    <p className="text-sm text-red-800">
                      <strong>Warning:</strong> This action cannot be undone. All your data will be permanently deleted.
                    </p>
                  </div>
                  <div>
                    <label className="block text-sm font-medium text-gray-700 mb-2">
                      Type "DELETE" to confirm
                    </label>
                    <input
                      type="text"
                      value={deleteConfirmation}
                      onChange={(e) => setDeleteConfirmation(e.target.value)}
                      className="input-field input-responsive"
                      placeholder="Type DELETE to confirm"
                    />
                  </div>
                </div>
                <div className="flex justify-end space-x-3 mt-6">
                  <button
                    onClick={() => setShowDeleteModal(false)}
                    className="btn-outline button-responsive"
                  >
                    Cancel
                  </button>
                  <button
                    onClick={handleAccountDeletion}
                    disabled={isLoading}
                    className="btn-outline border-red-300 text-red-700 hover:bg-red-50 button-responsive"
                  >
                    {isLoading ? 'Deleting...' : 'Delete Account'}
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>
      )}
    </div>
  )
}

export default Account
