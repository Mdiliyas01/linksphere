import React, { useState, useEffect } from 'react'
import { HelpCircle, MessageSquare, Mail, Search, Plus, Edit, Trash2, Star, ChevronDown, ChevronRight, Send, Phone, MapPin, Clock } from 'lucide-react'
import { api } from '../services/api'

interface FAQ {
  id: number
  category: string
  question: string
  answer: string
  is_published: boolean
  created_at: string
}

interface Feedback {
  id: number
  user_id: number
  subject: string
  message: string
  rating: number
  feedback_type: string
  status: string
  created_at: string
}

interface Contact {
  id: number
  name: string
  email: string
  subject: string
  message: string
  contact_type: string
  status: string
  created_at: string
}

interface SupportStats {
  faqs: { total: number; published: number }
  feedback: { total: number; pending: number }
  contacts: { total: number; new: number }
}

const Support: React.FC = () => {
  const [activeTab, setActiveTab] = useState<'knowledge' | 'feedback' | 'contact'>('knowledge')
  const [faqs, setFaqs] = useState<FAQ[]>([])
  const [feedback, setFeedback] = useState<Feedback[]>([])
  const [contacts, setContacts] = useState<Contact[]>([])
  const [stats, setStats] = useState<SupportStats | null>(null)
  const [loading, setLoading] = useState(true)
  const [searchTerm, setSearchTerm] = useState('')
  const [selectedCategory, setSelectedCategory] = useState<string>('all')
  const [expandedFAQs, setExpandedFAQs] = useState<Set<number>>(new Set())
  const [showNewFAQModal, setShowNewFAQModal] = useState(false)
  const [showFeedbackModal, setShowFeedbackModal] = useState(false)
  const [showContactModal, setShowContactModal] = useState(false)

  // FAQ form state
  const [newFAQ, setNewFAQ] = useState({
    category: '',
    question: '',
    answer: '',
    is_published: false
  })

  // Feedback form state
  const [newFeedback, setNewFeedback] = useState({
    subject: '',
    message: '',
    rating: 5,
    feedback_type: 'general'
  })

  // Contact form state
  const [newContact, setNewContact] = useState({
    name: '',
    email: '',
    subject: '',
    message: '',
    contact_type: 'general'
  })

  useEffect(() => {
    fetchSupportData()
  }, [])

  const fetchSupportData = async () => {
    try {
      setLoading(true)
      
      // Fetch FAQs
      const faqsResponse = await api.get('/support/faqs')
      
      if (faqsResponse.data.status === 'success') {
        setFaqs(faqsResponse.data.data)
      }

      // Fetch feedback
      const feedbackResponse = await api.get('/support/feedback')
      
      if (feedbackResponse.data.status === 'success') {
        setFeedback(feedbackResponse.data.data)
      }

      // Fetch support stats
      const statsResponse = await api.get('/support/stats')
      
      if (statsResponse.data.status === 'success') {
        setStats(statsResponse.data.data.stats)
      }

      setLoading(false)
    } catch (error) {
      console.error('Error fetching support data:', error)
      setLoading(false)
    }
  }

  const handleCreateFAQ = async () => {
    try {
      // Validate required fields
      if (!newFAQ.category.trim()) {
        alert('Please select a category for the FAQ')
        return
      }
      
      if (!newFAQ.question.trim()) {
        alert('Please enter the FAQ question')
        return
      }
      
      if (!newFAQ.answer.trim()) {
        alert('Please enter the FAQ answer')
        return
      }

      const response = await api.post('/support/faqs', newFAQ)

      if (response.data.status === 'success') {
        alert('FAQ created successfully!')
        setShowNewFAQModal(false)
        setNewFAQ({
          category: '',
          question: '',
          answer: '',
          is_published: false
        })
        fetchSupportData()
      } else {
        alert(`Failed to create FAQ: ${response.data.error}`)
      }
    } catch (error) {
      console.error('Error creating FAQ:', error)
      alert('Failed to create FAQ')
    }
  }

  const handleSubmitFeedback = async () => {
    try {
      // Validate required fields
      if (!newFeedback.subject.trim()) {
        alert('Please enter a subject for your feedback')
        return
      }
      
      if (!newFeedback.message.trim()) {
        alert('Please enter your feedback message')
        return
      }
      
      if (!newFeedback.feedback_type) {
        alert('Please select a feedback type')
        return
      }

      const response = await api.post('/support/feedback/create', newFeedback)

      if (response.data.status === 'success') {
        alert('Feedback submitted successfully!')
        setShowFeedbackModal(false)
        setNewFeedback({
          subject: '',
          message: '',
          rating: 5,
          feedback_type: 'general'
        })
        fetchSupportData()
      } else {
        alert(`Failed to submit feedback: ${response.data.error}`)
      }
    } catch (error) {
      console.error('Error submitting feedback:', error)
      alert('Failed to submit feedback')
    }
  }

  const handleSubmitContact = async () => {
    try {
      // Validate required fields
      if (!newContact.name.trim()) {
        alert('Please enter your name')
        return
      }
      
      if (!newContact.email.trim()) {
        alert('Please enter your email address')
        return
      }
      
      if (!newContact.subject.trim()) {
        alert('Please enter a subject')
        return
      }
      
      if (!newContact.message.trim()) {
        alert('Please enter your message')
        return
      }
      
      // Basic email validation
      const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/
      if (!emailRegex.test(newContact.email)) {
        alert('Please enter a valid email address')
        return
      }

      const response = await api.post('/support/contacts/create', newContact)

      if (response.data.status === 'success') {
        alert('Contact form submitted successfully!')
        setShowContactModal(false)
        setNewContact({
          name: '',
          email: '',
          subject: '',
          message: '',
          contact_type: 'general'
        })
      } else {
        alert(`Failed to submit contact form: ${response.data.error}`)
      }
    } catch (error) {
      console.error('Error submitting contact form:', error)
      alert('Failed to submit contact form')
    }
  }

  const toggleFAQ = (faqId: number) => {
    const newExpanded = new Set(expandedFAQs)
    if (newExpanded.has(faqId)) {
      newExpanded.delete(faqId)
    } else {
      newExpanded.add(faqId)
    }
    setExpandedFAQs(newExpanded)
  }

  const getFilteredFAQs = () => {
    let filtered = faqs
    
    if (selectedCategory !== 'all') {
      filtered = filtered.filter(faq => faq.category === selectedCategory)
    }
    
    if (searchTerm) {
      filtered = filtered.filter(faq => 
        faq.question.toLowerCase().includes(searchTerm.toLowerCase()) ||
        faq.answer.toLowerCase().includes(searchTerm.toLowerCase()) ||
        faq.category.toLowerCase().includes(searchTerm.toLowerCase())
      )
    }
    
    return filtered
  }

  const getFAQCategories = () => {
    const categories = Array.from(new Set(faqs.map(faq => faq.category)))
    return ['all', ...categories]
  }

  const getStatusColor = (status: string) => {
    switch (status) {
      case 'resolved': return 'text-green-600 bg-green-100'
      case 'in_progress': return 'text-blue-600 bg-blue-100'
      case 'pending': return 'text-yellow-600 bg-yellow-100'
      case 'closed': return 'text-gray-600 bg-gray-100'
      case 'new': return 'text-purple-600 bg-purple-100'
      default: return 'text-gray-600 bg-gray-100'
    }
  }

  const getFeedbackTypeColor = (type: string) => {
    switch (type) {
      case 'bug_report': return 'text-red-600 bg-red-100'
      case 'feature_request': return 'text-blue-600 bg-blue-100'
      case 'praise': return 'text-green-600 bg-green-100'
      case 'complaint': return 'text-orange-600 bg-orange-100'
      default: return 'text-gray-600 bg-gray-100'
    }
  }

  const renderStars = (rating: number) => {
    return Array.from({ length: 5 }, (_, i) => (
      <Star
        key={i}
        className={`w-4 h-4 ${i < rating ? 'text-yellow-400 fill-current' : 'text-gray-300'}`}
      />
    ))
  }

  return (
    <div className="space-y-6">
      {/* Header */}
      <div className="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
        <div className="flex flex-col lg:flex-row lg:items-center lg:justify-between space-y-4 lg:space-y-0">
          <div>
            <h1 className="text-2xl font-bold text-gray-900">Support & Help Center</h1>
            <p className="text-gray-600">Get help, submit feedback, and contact our support team</p>
          </div>
        </div>
      </div>

      {/* Stats */}
      {stats && (
        <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
          <div className="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <div className="flex items-center">
              <div className="p-2 bg-blue-100 rounded-lg">
                <HelpCircle className="w-6 h-6 text-blue-600" />
              </div>
              <div className="ml-4">
                <p className="text-sm font-medium text-gray-600">Total FAQs</p>
                <p className="text-2xl font-bold text-gray-900">{stats.faqs.total}</p>
                <p className="text-xs text-gray-500">{stats.faqs.published} published</p>
              </div>
            </div>
          </div>
          
          <div className="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <div className="flex items-center">
              <div className="p-2 bg-green-100 rounded-lg">
                <MessageSquare className="w-6 h-6 text-green-600" />
              </div>
              <div className="ml-4">
                <p className="text-sm font-medium text-gray-600">Feedback</p>
                <p className="text-2xl font-bold text-gray-900">{stats.feedback.total}</p>
                <p className="text-xs text-gray-500">{stats.feedback.pending} pending</p>
              </div>
            </div>
          </div>
          
          <div className="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <div className="flex items-center">
              <div className="p-2 bg-purple-100 rounded-lg">
                <Mail className="w-6 h-6 text-purple-600" />
              </div>
              <div className="ml-4">
                <p className="text-sm font-medium text-gray-600">Contact Forms</p>
                <p className="text-2xl font-bold text-gray-900">{stats.contacts.total}</p>
                <p className="text-xs text-gray-500">{stats.contacts.new} new</p>
              </div>
            </div>
          </div>
        </div>
      )}

      {/* Tabs */}
      <div className="bg-white rounded-lg shadow-sm border border-gray-200">
        <div className="border-b border-gray-200">
          <nav className="flex space-x-8 px-6">
            <button
              onClick={() => setActiveTab('knowledge')}
              className={`py-4 px-1 border-b-2 font-medium text-sm ${
                activeTab === 'knowledge'
                  ? 'border-primary-500 text-primary-600'
                  : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'
              }`}
            >
              Knowledge Base
            </button>
            <button
              onClick={() => setActiveTab('feedback')}
              className={`py-4 px-1 border-b-2 font-medium text-sm ${
                activeTab === 'feedback'
                  ? 'border-primary-500 text-primary-600'
                  : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'
              }`}
            >
              Feedback
            </button>
            <button
              onClick={() => setActiveTab('contact')}
              className={`py-4 px-1 border-b-2 font-medium text-sm ${
                activeTab === 'contact'
                  ? 'border-primary-500 text-primary-600'
                  : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'
              }`}
            >
              Contact Support
            </button>
          </nav>
        </div>

        <div className="p-6">
          {/* Knowledge Base Tab */}
          {activeTab === 'knowledge' && (
            <div className="space-y-6">
              <div className="flex flex-col lg:flex-row lg:items-center lg:justify-between space-y-4 lg:space-y-0">
                <div className="flex flex-col sm:flex-row items-start sm:items-center space-y-3 sm:space-y-0 sm:space-x-4">
                  <div className="relative">
                    <Search className="absolute left-3 top-1/2 transform -translate-y-1/2 w-4 h-4 text-gray-400" />
                    <input
                      type="text"
                      placeholder="Search FAQs..."
                      value={searchTerm}
                      onChange={(e) => setSearchTerm(e.target.value)}
                      className="pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 w-full sm:w-64"
                    />
                  </div>
                  
                  <select
                    value={selectedCategory}
                    onChange={(e) => setSelectedCategory(e.target.value)}
                    className="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                  >
                    {getFAQCategories().map(category => (
                      <option key={category} value={category}>
                        {category === 'all' ? 'All Categories' : category}
                      </option>
                    ))}
                  </select>
                </div>
                
                <button
                  onClick={() => setShowNewFAQModal(true)}
                  className="btn-primary inline-flex items-center"
                >
                  <Plus className="w-4 h-4 mr-2" />
                  Add FAQ
                </button>
              </div>

              {loading ? (
                <div className="text-center py-8">
                  <div className="animate-spin rounded-full h-8 w-8 border-b-2 border-primary-600 mx-auto mb-4"></div>
                  <p className="text-gray-500">Loading FAQs...</p>
                </div>
              ) : getFilteredFAQs().length > 0 ? (
                <div className="space-y-4">
                  {getFilteredFAQs().map((faq) => (
                    <div key={faq.id} className="border border-gray-200 rounded-lg">
                      <button
                        onClick={() => toggleFAQ(faq.id)}
                        className="w-full px-6 py-4 text-left hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-inset"
                      >
                        <div className="flex items-center justify-between">
                          <div className="flex-1">
                            <h3 className="text-lg font-medium text-gray-900 mb-1">{faq.question}</h3>
                            <p className="text-sm text-gray-500">Category: {faq.category}</p>
                          </div>
                          {expandedFAQs.has(faq.id) ? (
                            <ChevronDown className="w-5 h-5 text-gray-400" />
                          ) : (
                            <ChevronRight className="w-5 h-5 text-gray-400" />
                          )}
                        </div>
                      </button>
                      
                      {expandedFAQs.has(faq.id) && (
                        <div className="px-6 pb-4 border-t border-gray-100">
                          <div className="pt-4">
                            <p className="text-gray-700 whitespace-pre-wrap">{faq.answer}</p>
                            <div className="mt-3 flex items-center justify-between">
                              <span className="text-xs text-gray-500">
                                Created: {new Date(faq.created_at).toLocaleDateString()}
                              </span>
                              <div className="flex space-x-2">
                                <button className="text-sm text-primary-600 hover:text-primary-800">
                                  <Edit className="w-4 h-4 mr-1 inline" />
                                  Edit
                                </button>
                                <button className="text-sm text-red-600 hover:text-red-800">
                                  <Trash2 className="w-4 h-4 mr-1 inline" />
                                  Delete
                                </button>
                              </div>
                            </div>
                          </div>
                        </div>
                      )}
                    </div>
                  ))}
                </div>
              ) : (
                <div className="text-center py-8">
                  <HelpCircle className="w-12 h-12 mx-auto mb-4 text-gray-300" />
                  <h3 className="text-lg font-medium text-gray-900 mb-2">No FAQs found</h3>
                  <p className="text-gray-500 mb-4">
                    {searchTerm || selectedCategory !== 'all' 
                      ? 'Try adjusting your search or category filter.'
                      : 'Get started by adding your first FAQ.'
                    }
                  </p>
                  {!searchTerm && selectedCategory === 'all' && (
                    <button
                      onClick={() => setShowNewFAQModal(true)}
                      className="btn-primary"
                    >
                      <Plus className="w-4 h-4 mr-2" />
                      Add First FAQ
                    </button>
                  )}
                </div>
              )}
            </div>
          )}

          {/* Feedback Tab */}
          {activeTab === 'feedback' && (
            <div className="space-y-6">
              <div className="flex items-center justify-between">
                <h3 className="text-lg font-medium text-gray-900">Your Feedback</h3>
                <button
                  onClick={() => setShowFeedbackModal(true)}
                  className="btn-primary"
                >
                  <Plus className="w-4 h-4 mr-2" />
                  Submit New Feedback
                </button>
              </div>

              {feedback.length > 0 ? (
                <div className="space-y-4">
                  {feedback.map((item) => (
                    <div key={item.id} className="border border-gray-200 rounded-lg p-6">
                      <div className="flex flex-col lg:flex-row lg:items-start lg:justify-between space-y-4 lg:space-y-0">
                        <div className="flex-1">
                          <div className="flex items-center space-x-3 mb-3">
                            <span className={`px-3 py-1 rounded-full text-xs font-medium ${getStatusColor(item.status)}`}>
                              {item.status.replace('_', ' ')}
                            </span>
                            <span className={`px-3 py-1 rounded-full text-xs font-medium ${getFeedbackTypeColor(item.feedback_type)}`}>
                              {item.feedback_type.replace('_', ' ')}
                            </span>
                          </div>
                          
                          <h4 className="text-lg font-medium text-gray-900 mb-2">{item.subject}</h4>
                          <p className="text-gray-700 mb-3">{item.message}</p>
                          
                          <div className="flex items-center space-x-4 text-sm text-gray-500">
                            <div className="flex items-center space-x-1">
                              {renderStars(item.rating)}
                              <span className="ml-1">({item.rating}/5)</span>
                            </div>
                            <span>•</span>
                            <span>{new Date(item.created_at).toLocaleDateString()}</span>
                          </div>
                        </div>
                        
                        <div className="flex space-x-2">
                          <button className="btn-outline text-sm px-3 py-2">
                            <Edit className="w-4 h-4 mr-1" />
                            Edit
                          </button>
                        </div>
                      </div>
                    </div>
                  ))}
                </div>
              ) : (
                <div className="text-center py-8">
                  <MessageSquare className="w-12 h-12 mx-auto mb-4 text-gray-300" />
                  <h3 className="text-lg font-medium text-gray-900 mb-2">No feedback submitted yet</h3>
                  <p className="text-gray-500 mb-4">Share your thoughts and help us improve the platform.</p>
                  <button
                    onClick={() => setShowFeedbackModal(true)}
                    className="btn-primary"
                  >
                    <MessageSquare className="w-4 h-4 mr-2" />
                    Submit First Feedback
                  </button>
                </div>
              )}
            </div>
          )}

          {/* Contact Tab */}
          {activeTab === 'contact' && (
            <div className="space-y-6">
              <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
                {/* Contact Information */}
                <div className="lg:col-span-1 space-y-6">
                  <div className="bg-gray-50 rounded-lg p-6">
                    <h3 className="text-lg font-medium text-gray-900 mb-4">Get in Touch</h3>
                    
                    <div className="space-y-4">
                      <div className="flex items-start space-x-3">
                        <Mail className="w-5 h-5 text-primary-600 mt-0.5" />
                        <div>
                          <p className="font-medium text-gray-900">Email Support</p>
                          <p className="text-sm text-gray-600">support@linksphere.com</p>
                        </div>
                      </div>
                      
                      <div className="flex items-start space-x-3">
                        <Phone className="w-5 h-5 text-primary-600 mt-0.5" />
                        <div>
                          <p className="font-medium text-gray-900">Phone Support</p>
                          <p className="text-sm text-gray-600">+1 (555) 123-4567</p>
                        </div>
                      </div>
                      
                      <div className="flex items-start space-x-3">
                        <Clock className="w-5 h-5 text-primary-600 mt-0.5" />
                        <div>
                          <p className="font-medium text-gray-900">Support Hours</p>
                          <p className="text-sm text-gray-600">Mon-Fri: 9AM-6PM EST</p>
                        </div>
                      </div>
                    </div>
                  </div>
                  
                  <div className="bg-primary-50 rounded-lg p-6">
                    <h4 className="font-medium text-primary-900 mb-2">Need Immediate Help?</h4>
                    <p className="text-sm text-primary-700 mb-3">
                      Check our Knowledge Base for quick answers to common questions.
                    </p>
                    <button
                      onClick={() => setActiveTab('knowledge')}
                      className="text-sm text-primary-600 hover:text-primary-800 font-medium"
                    >
                      Browse FAQs →
                    </button>
                  </div>
                </div>
                
                {/* Contact Form */}
                <div className="lg:col-span-2">
                  <div className="bg-white border border-gray-200 rounded-lg p-6">
                    <h3 className="text-lg font-medium text-gray-900 mb-4">Send us a Message</h3>
                    
                    <form className="space-y-4">
                      <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                          <label className="block text-sm font-medium text-gray-700 mb-1">Name *</label>
                          <input
                            type="text"
                            value={newContact.name}
                            onChange={(e) => setNewContact({ ...newContact, name: e.target.value })}
                            className="input-field w-full"
                            placeholder="Your full name"
                          />
                        </div>
                        
                        <div>
                          <label className="block text-sm font-medium text-gray-700 mb-1">Email *</label>
                          <input
                            type="email"
                            value={newContact.email}
                            onChange={(e) => setNewContact({ ...newContact, email: e.target.value })}
                            className="input-field w-full"
                            placeholder="your.email@example.com"
                          />
                        </div>
                      </div>
                      
                      <div>
                        <label className="block text-sm font-medium text-gray-700 mb-1">Subject *</label>
                        <input
                          type="text"
                          value={newContact.subject}
                          onChange={(e) => setNewContact({ ...newContact, subject: e.target.value })}
                          className="input-field w-full"
                          placeholder="Brief description of your inquiry"
                        />
                      </div>
                      
                      <div>
                        <label className="block text-sm font-medium text-gray-700 mb-1">Message Type</label>
                        <select
                          value={newContact.contact_type}
                          onChange={(e) => setNewContact({ ...newContact, contact_type: e.target.value })}
                          className="input-field w-full"
                        >
                          <option value="general">General Inquiry</option>
                          <option value="technical">Technical Support</option>
                          <option value="billing">Billing Question</option>
                          <option value="partnership">Partnership</option>
                          <option value="other">Other</option>
                        </select>
                      </div>
                      
                      <div>
                        <label className="block text-sm font-medium text-gray-700 mb-1">Message *</label>
                        <textarea
                          rows={4}
                          value={newContact.message}
                          onChange={(e) => setNewContact({ ...newContact, message: e.target.value })}
                          className="input-field w-full"
                          placeholder="Please describe your inquiry in detail..."
                        />
                      </div>
                      
                      <div className="flex justify-end">
                        <button
                          type="button"
                          onClick={handleSubmitContact}
                          disabled={!newContact.name || !newContact.email || !newContact.subject || !newContact.message}
                          className="btn-primary"
                        >
                          <Send className="w-4 h-4 mr-2" />
                          Send Message
                        </button>
                      </div>
                    </form>
                  </div>
                </div>
              </div>
            </div>
          )}
        </div>
      </div>

      {/* New FAQ Modal */}
      {showNewFAQModal && (
        <div className="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 z-50">
          <div className="bg-white rounded-lg p-6 w-full max-w-2xl max-h-[90vh] overflow-y-auto">
            <h3 className="text-lg font-medium text-gray-900 mb-4">Create New FAQ</h3>
            
            <div className="space-y-4">
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">Category *</label>
                <input
                  type="text"
                  value={newFAQ.category}
                  onChange={(e) => setNewFAQ({ ...newFAQ, category: e.target.value })}
                  className="input-field w-full"
                  placeholder="e.g., Getting Started, Features, Billing"
                />
              </div>
              
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">Question *</label>
                <input
                  type="text"
                  value={newFAQ.question}
                  onChange={(e) => setNewFAQ({ ...newFAQ, question: e.target.value })}
                  className="input-field w-full"
                  placeholder="Enter the question"
                />
              </div>
              
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">Answer *</label>
                <textarea
                  rows={6}
                  value={newFAQ.answer}
                  onChange={(e) => setNewFAQ({ ...newFAQ, answer: e.target.value })}
                  className="input-field w-full"
                  placeholder="Provide a detailed answer..."
                />
              </div>
              
              <div className="flex items-center">
                <input
                  type="checkbox"
                  id="is_published"
                  checked={newFAQ.is_published}
                  onChange={(e) => setNewFAQ({ ...newFAQ, is_published: e.target.checked })}
                  className="rounded border-gray-300 text-primary-600 focus:ring-primary-500"
                />
                <label htmlFor="is_published" className="ml-2 text-sm text-gray-700">
                  Publish immediately
                </label>
              </div>
            </div>
            
            <div className="flex space-x-3 mt-6">
              <button
                onClick={() => setShowNewFAQModal(false)}
                className="btn-outline flex-1"
              >
                Cancel
              </button>
              <button
                onClick={handleCreateFAQ}
                disabled={!newFAQ.category || !newFAQ.question || !newFAQ.answer}
                className="btn-primary flex-1"
              >
                Create FAQ
              </button>
            </div>
          </div>
        </div>
      )}

      {/* Feedback Modal */}
      {showFeedbackModal && (
        <div className="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 z-50">
          <div className="bg-white rounded-lg p-6 w-full max-w-2xl max-h-[90vh] overflow-y-auto">
            <h3 className="text-lg font-medium text-gray-900 mb-4">Submit Feedback</h3>
            
            <div className="space-y-4">
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">Subject *</label>
                <input
                  type="text"
                  value={newFeedback.subject}
                  onChange={(e) => setNewFeedback({ ...newFeedback, subject: e.target.value })}
                  className="input-field w-full"
                  placeholder="Brief description of your feedback"
                />
              </div>
              
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">Feedback Type *</label>
                <select
                  value={newFeedback.feedback_type}
                  onChange={(e) => setNewFeedback({ ...newFeedback, feedback_type: e.target.value })}
                  className="input-field w-full"
                >
                  <option value="general">General Feedback</option>
                  <option value="bug_report">Bug Report</option>
                  <option value="feature_request">Feature Request</option>
                  <option value="complaint">Complaint</option>
                  <option value="praise">Praise</option>
                </select>
              </div>
              
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">Rating</label>
                <div className="flex items-center space-x-1">
                  {[1, 2, 3, 4, 5].map((star) => (
                    <button
                      key={star}
                      type="button"
                      onClick={() => setNewFeedback({ ...newFeedback, rating: star })}
                      className="focus:outline-none"
                    >
                      <Star
                        className={`w-6 h-6 ${
                          star <= newFeedback.rating ? 'text-yellow-400 fill-current' : 'text-gray-300'
                        }`}
                      />
                    </button>
                  ))}
                  <span className="ml-2 text-sm text-gray-500">({newFeedback.rating}/5)</span>
                </div>
              </div>
              
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">Message *</label>
                <textarea
                  rows={4}
                  value={newFeedback.message}
                  onChange={(e) => setNewFeedback({ ...newFeedback, message: e.target.value })}
                  className="input-field w-full"
                  placeholder="Please share your detailed feedback..."
                />
              </div>
            </div>
            
            <div className="flex space-x-3 mt-6">
              <button
                onClick={() => setShowFeedbackModal(false)}
                className="btn-outline flex-1"
              >
                Cancel
              </button>
              <button
                onClick={handleSubmitFeedback}
                disabled={!newFeedback.subject || !newFeedback.message}
                className="btn-primary flex-1"
              >
                Submit Feedback
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  )
}

export default Support
