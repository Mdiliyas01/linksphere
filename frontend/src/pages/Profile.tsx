import React, { useState, useEffect, useRef } from 'react'
import { useAuth } from '../contexts/AuthContext'
import { profileAPI, socialLinksAPI, partnershipsAPI, authAPI } from '../services/api'
import { QRCodeSVG } from 'qrcode.react'
import { 
  Plus, 
  Edit, 
  Trash2, 
  Eye, 
  QrCode, 
  Smartphone, 
  Users, 
  X, 
  MapPin, 
  Camera, 
  Save, 
  Download, 
  Share2, 
  Link as LinkIcon,
  Instagram,
  Twitter,
  Linkedin,
  Github,
  Youtube,
  Globe,
  Copy,
  GripVertical,
  Check,
  AlertCircle,
  Upload,
  RotateCcw,
  ZoomIn,
  ZoomOut
} from 'lucide-react'

interface SocialLink {
  id: string
  platform: string
  url: string
  title: string
  icon: any
  color: string
  isCustom?: boolean
}

interface ProfileData {
  full_name: string
  username: string
  bio: string
  tagline: string
  location: string
  website: string
  avatar?: string // Make avatar optional
}

interface Partnership {
  id: string
  partner_name: string
  partner_logo: string
  description: string
  website: string
  start_date?: string
  end_date?: string
  is_active: boolean
}

const Profile: React.FC = () => {
  const { user, loading } = useAuth()
  
  // Redirect to login if no user is authenticated
  useEffect(() => {
    if (!loading && !user) {
      window.location.href = '/login'
      return
    }
  }, [user, loading])
  
  // Show loading while user is being fetched
  if (loading) {
    return (
      <div className="min-h-screen bg-gray-50 flex items-center justify-center">
        <div className="text-center">
          <div className="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600 mx-auto mb-4"></div>
          <p className="text-gray-600">Loading profile...</p>
        </div>
      </div>
    )
  }
  
  // Don't render if no user (will redirect)
  if (!user) {
    return null
  }
  
  // Helper function to generate public profile URLs
  const generatePublicProfileUrl = (username: string): string => {
    // Check if we're in development mode by checking hostname
    if (window.location.hostname === 'localhost' && window.location.port === '3000') {
      // Development mode - use localhost with Vite dev server port
      return `http://localhost:3000/u/${username}`
    }
    
    // Production mode - use the current origin
    return `${window.location.origin}/u/${username}`
  }

  // Helper function to generate backend URLs for images
  const generateBackendUrl = (path: string): string => {
    if (window.location.hostname === 'localhost' && window.location.port === '3000') {
      return `http://localhost/linksphere/backend/${path}`
    }
    return `${window.location.origin}/backend/${path}`
  }
  
  const [activeTab, setActiveTab] = useState('basic-info')
  const [showMobilePreview, setShowMobilePreview] = useState(false)
  const [isLoading, setIsLoading] = useState(false)
  const [message, setMessage] = useState('')
  const [messageType, setMessageType] = useState<'success' | 'error'>('success')
  const [hasUnsavedChangesFlag, setHasUnsavedChangesFlag] = useState(false)
  
  // Current user info from auth - use the user from AuthContext
  const currentUser = user
  
  // Profile data (persisted from backend)
  const [profileData, setProfileData] = useState<ProfileData>({
    full_name: '',
    username: '',
    tagline: '',
    location: '',
    avatar: '',
    bio: '',
    website: ''
  })
  
  // Editing state for profile data
  const [editingProfileData, setEditingProfileData] = useState<ProfileData>({
    full_name: '',
    username: '',
    tagline: '',
    location: '',
    bio: '',
    website: ''
  })
  
  // Social links state (persisted data from backend)
  const [socialLinks, setSocialLinks] = useState<{
    instagram: string
    twitter: string
    linkedin: string
    github: string
    youtube: string
    website: string
  }>({
    instagram: '',
    twitter: '',
    linkedin: '',
    github: '',
    youtube: '',
    website: ''
  })

  // Local editing state for social links (what user is currently typing)
  const [editingSocialLinks, setEditingSocialLinks] = useState<{
    instagram: string
    twitter: string
    linkedin: string
    github: string
    youtube: string
    website: string
  }>(() => {
    // Initialize from localStorage if available, otherwise empty
    const saved = localStorage.getItem('editingSocialLinks')
    return saved ? JSON.parse(saved) : {
      instagram: '',
      twitter: '',
      linkedin: '',
      github: '',
      youtube: '',
      website: ''
    }
  })

  // Custom setter that automatically saves to localStorage
  const setEditingSocialLinksWithPersistence = (
    newValue: typeof editingSocialLinks | ((prev: typeof editingSocialLinks) => typeof editingSocialLinks)
  ) => {
    setEditingSocialLinks(prevState => {
      const newState = typeof newValue === 'function' ? newValue(prevState) : newValue
      // Save to localStorage for persistence across page switches
      localStorage.setItem('editingSocialLinks', JSON.stringify(newState))
      return newState
    })
  }

  // Platform configuration for UI display
  const platformConfig = [
    { key: 'instagram', platform: 'Instagram', icon: Instagram, color: 'bg-gradient-to-r from-pink-500 to-purple-500' },
    { key: 'twitter', platform: 'Twitter', icon: Twitter, color: 'bg-blue-400' },
    { key: 'linkedin', platform: 'LinkedIn', icon: Linkedin, color: 'bg-blue-600' },
    { key: 'github', platform: 'GitHub', icon: Github, color: 'bg-gray-800' },
    { key: 'youtube', platform: 'YouTube', icon: Youtube, color: 'bg-red-600' },
    { key: 'website', platform: 'Website', icon: Globe, color: 'bg-green-600' }
  ]
  
  const [customLinks, setCustomLinks] = useState<Array<{ id: string, title: string, url: string }>>([])
  const [editingCustomLinks, setEditingCustomLinks] = useState<Array<{ id: string, title: string, url: string }>>(() => {
    // Initialize from localStorage if available, otherwise empty
    const saved = localStorage.getItem('editingCustomLinks')
    return saved ? JSON.parse(saved) : []
  })

  // Custom setter for custom links that automatically saves to localStorage
  const setEditingCustomLinksWithPersistence = (newValue: any) => {
    setEditingCustomLinks(prevState => {
      const newState = typeof newValue === 'function' ? newValue(prevState) : newValue
      // Save to localStorage for persistence across page switches
      localStorage.setItem('editingCustomLinks', JSON.stringify(newState))
      return newState
    })
  }
  
  const [showAddLinkModal, setShowAddLinkModal] = useState(false)
  const [editingLink, setEditingLink] = useState<string | null>(null)
  const [newCustomLink, setNewCustomLink] = useState({ title: '', url: '' })
  const [selectedFile, setSelectedFile] = useState<File | null>(null)
  const [previewUrl, setPreviewUrl] = useState<string>('')
  const [showQRCode, setShowQRCode] = useState(false)
  const [qrCodeData, setQrCodeData] = useState('')
  
  // Enhanced image handling states
  const [isDragOver, setIsDragOver] = useState(false)
  const [imageError, setImageError] = useState<string>('')
  const [showImageEditor, setShowImageEditor] = useState(false)
  const [imageRotation, setImageRotation] = useState(0)
  const [imageScale, setImageScale] = useState(1)
  const [imageCrop, setImageCrop] = useState({ x: 0, y: 0 })
  const [isDragging, setIsDragging] = useState(false)
  const [dragStart, setDragStart] = useState({ x: 0, y: 0 })
  
  // Profile picture modal states
  const [showProfileModal, setShowProfileModal] = useState(false)
  const [tempImageFile, setTempImageFile] = useState<File | null>(null)
  const [tempPreviewUrl, setTempPreviewUrl] = useState<string>('')
  const [tempImageRotation, setTempImageRotation] = useState(0)
  const [tempImageScale, setTempImageScale] = useState(1)
  const [tempImageCrop, setTempImageCrop] = useState({ x: 0, y: 0 })
  const [isTempDragging, setIsTempDragging] = useState(false)
  const [tempDragStart, setTempDragStart] = useState({ x: 0, y: 0 })
  const [tempImageError, setTempImageError] = useState<string>('')
  
  // Partnership state
  const [partnerships, setPartnerships] = useState<Partnership[]>([])
  const [showPartnershipModal, setShowPartnershipModal] = useState(false)
  const [editingPartnership, setEditingPartnership] = useState<Partnership | null>(null)
  const [partnershipForm, setPartnershipForm] = useState({
    partner_name: '',
    partner_logo: '',
    description: '',
    website: '',
    start_date: '',
    end_date: ''
  })
  
  const fileInputRef = useRef<HTMLInputElement>(null)
  const fileInputRef2 = useRef<HTMLInputElement>(null)
  const dropZoneRef = useRef<HTMLDivElement>(null)
  const imageRef = useRef<HTMLImageElement>(null)
  const modalFileInputRef = useRef<HTMLInputElement>(null)
  const modalImageRef = useRef<HTMLImageElement>(null)

  const tabs = [
    { id: 'basic-info', name: 'Basic Info', icon: Users },
    { id: 'links-media', name: 'Links & Media', icon: LinkIcon },
    { id: 'partnerships', name: 'Partnerships & Collaborations', icon: Users },
    { id: 'qr-code', name: 'QR Code', icon: QrCode },
    { id: 'preview', name: 'Preview', icon: Eye }
  ]

  // Function to handle tab switching with data refresh
  const handleTabChange = async (tabId: string) => {
    console.log('Tab change requested:', { from: activeTab, to: tabId, hasUnsavedChanges: hasUnsavedChangesFlag })
    
    // Check if there are unsaved changes before switching tabs
    if (activeTab === 'links-media') {
      if (hasUnsavedChanges()) {
        console.log('Unsaved changes detected, showing confirmation dialog')
        // Show warning about unsaved changes
        const confirmSwitch = window.confirm(
          'You have unsaved changes in your social links. These changes will be saved automatically. Continue switching tabs?'
        )
        if (!confirmSwitch) {
          console.log('User cancelled tab switch')
          return // Don't switch tabs if user cancels
        }
        // Auto-save changes before switching tabs to prevent data loss
        try {
          setIsLoading(true)
          await saveSocialLinks()
          setMessage('Changes saved automatically before switching tabs')
          setMessageType('success')
          console.log('Changes auto-saved successfully')
        } catch (error) {
          setMessage('Failed to auto-save changes. Please save manually before switching tabs.')
          setMessageType('error')
          console.log('Auto-save failed:', error)
          return // Don't switch tabs if save fails
        } finally {
          setIsLoading(false)
        }
      }
    }
    
    setActiveTab(tabId)
    console.log('Tab changed to:', tabId)
    
    // Refresh data when switching to certain tabs to ensure persistence
    // Only refresh if there are no unsaved changes to prevent data loss
    if (tabId === 'preview' || tabId === 'qr-code') {
      if (shouldFetchSocialLinks()) {
        console.log('Fetching data for tab:', tabId)
        fetchProfileData()
        fetchSocialLinks()
        fetchPartnerships()
      } else {
        console.log('Skipping data fetch - unsaved changes detected')
      }
    }
  }

  // User data is now managed by AuthContext - no need for separate fetch

  useEffect(() => {
    if (currentUser) {
      // Only fetch data initially if there are no unsaved changes
      if (shouldFetchSocialLinks()) {
        fetchProfileData()
        fetchSocialLinks()
        fetchPartnerships()
      } else {
        // If there are unsaved changes, restore them instead of fetching fresh data
        restoreEditingStateFromStorage()
        
        // Still fetch basic profile data and partnerships (these don't interfere with social links)
        fetchProfileData()
        fetchPartnerships()
      }
    }
  }, [currentUser])

  // Add focus event listener to refresh data when Profile module becomes active
  useEffect(() => {
    const handleFocus = () => {
      // Only refresh data when the Profile module becomes active if there are no unsaved changes
      if (currentUser) {
        if (shouldFetchSocialLinks()) {
          fetchProfileData()
          fetchSocialLinks()
          fetchPartnerships()
        }
      }
    }

    // Listen for focus events (when user switches back to Profile module)
    window.addEventListener('focus', handleFocus)
    
    // Also refresh data when component becomes visible
    const handleVisibilityChange = () => {
      if (!document.hidden && currentUser) {
        if (shouldFetchSocialLinks()) {
          handleFocus()
        }
      }
    }
    
    document.addEventListener('visibilitychange', handleVisibilityChange)

    // Cleanup function to remove event listeners
    return () => {
      window.removeEventListener('focus', handleFocus)
      document.removeEventListener('visibilitychange', handleVisibilityChange)
    }
  }, [currentUser])

  // User data is now managed by AuthContext - no need for separate fetch

  // Enhanced data fetching with error handling and persistence
  const fetchProfileData = async () => {
    if (!currentUser) return
    
    try {
      setIsLoading(true)
      
      // Use the unified profile endpoint to fetch all data
      const profileResponse = await profileAPI.getUserProfile(currentUser.id.toString())
        
      if (profileResponse.data.status === 'success') {
        const data = profileResponse.data.data
        
        // Update profile data (persisted data)
        const newProfileData = {
          full_name: data.full_name || '',
          username: data.username || '',
          tagline: data.tagline || '',
          location: data.location || '',
          avatar: data.profile_pic || '',
          bio: data.bio || '',
          website: data.website || ''
        }
        setProfileData(newProfileData)
        
        // Update social links if available (persisted data)
        if (data.social_links && Array.isArray(data.social_links)) {
          const newSocialLinks: any = {}
          
          // Map backend social links to our new structure
          data.social_links.forEach((link: any) => {
            if (link.platform && !link.is_custom) {
              newSocialLinks[link.platform.toLowerCase()] = link.url || ''
            }
          })
          
          setSocialLinks(newSocialLinks)
          
          // Set custom links (persisted data)
          const customLinksData = data.social_links.filter((link: any) => link.is_custom)
          setCustomLinks(customLinksData.map((link: any) => ({
            id: link.id,
            title: link.title,
            url: link.url
          })))
        }
        
        // Initialize editing state with fetched data
        initializeEditingState()
      }
    } catch (error) {
      console.error('Error fetching profile data:', error)
      setMessage('Failed to load profile data')
      setMessageType('error')
    } finally {
      setIsLoading(false)
    }
  }

  const fetchSocialLinks = async () => {
    if (!currentUser) return
    
    // Prevent fetching if there are unsaved changes to avoid overwriting user input
    if (hasUnsavedChangesFlag) {
      console.log('Skipping fetchSocialLinks - unsaved changes detected')
      return
    }
    
    try {
      // Use the new persistent endpoint
      const response = await socialLinksAPI.getUserSocialLinks(currentUser.id.toString())
      if (response.data.status === 'success') {
        const links = response.data.data
        
        // Map backend data to frontend format for predefined platforms
        const newSocialLinks: any = {}
        
        links.forEach((link: any) => {
          if (link.platform && !link.is_custom) {
            newSocialLinks[link.platform.toLowerCase()] = link.url || ''
          }
        })
        
        // Only update if there are no unsaved changes
        if (!hasUnsavedChangesFlag) {
          setSocialLinks(newSocialLinks)
          
          // Set custom links
          const customLinksData = links.filter((link: any) => link.is_custom)
          setCustomLinks(customLinksData.map((link: any) => ({
            id: link.id,
            title: link.title,
            url: link.url
          })))
        } else {
          console.log('Skipping setSocialLinks - unsaved changes detected')
        }
      }
    } catch (error) {
      console.error('Error fetching social links:', error)
      setMessage('Failed to load social links')
      setMessageType('error')
    }
  }

  const fetchPartnerships = async () => {
    try {
      const response = await partnershipsAPI.getPartnerships()
      if (response.data.status === 'success') {
        setPartnerships(response.data.data)
      } else {
        setMessage('Failed to load partnerships')
        setMessageType('error')
      }
    } catch (error) {
      console.error('Error fetching partnerships:', error)
      setMessage('Failed to load partnerships')
      setMessageType('error')
    }
  }

  const handleInputChange = (field: string, value: string) => {
    setEditingProfileData(prev => ({ ...prev, [field]: value }))
  }

  // Enhanced save functions with better error handling
  const handleSaveProfile = async () => {
    if (!currentUser) return
    
    try {
      setIsLoading(true)
      
      // First save the basic profile data
      const profileUpdateData = {
        tagline: editingProfileData.tagline,
        location: editingProfileData.location,
        bio: editingProfileData.bio,
        website: editingProfileData.website
      }
      
      // Use the unified profile endpoint for basic info
      const profileResponse = await profileAPI.updateUserProfile(currentUser.id.toString(), profileUpdateData)
      if (profileResponse.data.status === 'success') {
        // Update the persisted data with new values
        setProfileData(prev => ({
          ...prev,
          tagline: editingProfileData.tagline,
          location: editingProfileData.location,
          bio: editingProfileData.bio,
          website: editingProfileData.website
        }))
        
        setMessage('Basic profile updated successfully!')
        setMessageType('success')
      } else {
        setMessage(profileResponse.data.message || 'Failed to update basic profile')
        setMessageType('error')
        return
      }
      
      // Then save social links if there are any
      const hasSocialLinks = Object.values(editingSocialLinks).some(url => url.trim()) || editingCustomLinks.length > 0
      
      if (hasSocialLinks) {
        const socialLinksData = {
          instagram: editingSocialLinks.instagram || '',
          twitter: editingSocialLinks.twitter || '',
          linkedin: editingSocialLinks.linkedin || '',
          github: editingSocialLinks.github || '',
          youtube: editingSocialLinks.youtube || '',
          website: editingSocialLinks.website || '',
          custom_links: editingCustomLinks.map(link => ({
            title: link.title,
            url: link.url
          }))
        }
        
        const socialLinksResponse = await socialLinksAPI.updateUserSocialLinks(currentUser.id.toString(), socialLinksData)
        if (socialLinksResponse.data.status === 'success') {
          // Update social links with new values
          setSocialLinks({ ...editingSocialLinks })
          setCustomLinks(editingCustomLinks.map(link => ({ ...link })))
          
          setMessage('Profile and social links updated successfully!')
          setMessageType('success')
        } else {
          setMessage('Profile updated but failed to save social links')
          setMessageType('error')
        }
      }
      
      // Reset editing state to empty (clear the form)
      resetEditingState()
      
      // Refresh data to ensure persistence
      await fetchProfileData()
      
      // Auto-regenerate QR code to reflect the latest profile information
      if (showQRCode) {
        console.log('Auto-regenerating QR code after profile update')
        await generateQRCode()
      }
      
    } catch (error: any) {
      console.error('Error updating profile:', error)
      setMessage(error.response?.data?.message || 'Failed to update profile')
      setMessageType('error')
    } finally {
      setIsLoading(false)
    }
  }

  const handleFileSelect = (event: React.ChangeEvent<HTMLInputElement>) => {
    const file = event.target.files?.[0]
    if (file) {
      handleFileValidation(file)
    }
  }

  // Function to show helpful image optimization guidance
  const showImageOptimizationGuidance = (message: string) => {
    const guidance = `${message}\n\nOptimization Tips:\n• Square images work best (1:1 aspect ratio)\n• Recommended size: 400x400 to 1200x1200 pixels\n• Keep file size under 5MB for faster loading\n• JPG/PNG formats are optimized automatically`
    setImageError(guidance)
  }

  const handleFileValidation = (file: File) => {
    // Reset previous errors
    setImageError('')
    
    // Check if it's an image file
    if (!file.type.startsWith('image/')) {
      showImageOptimizationGuidance('Please select an image file.')
      return
    }
    
    // Check file size (warn if over 10MB for performance)
    if (file.size > 10 * 1024 * 1024) {
      showImageOptimizationGuidance('Large file detected. For best performance, consider using a smaller image.')
      // Still allow the upload, just warn
    }
    
    // Check image dimensions and provide guidance
    const img = new Image()
    img.onload = () => {
      const { width, height } = img
      
      // Provide helpful guidance based on image characteristics
      let guidanceMessage = ''
      
      if (width < 200 || height < 200) {
        guidanceMessage = 'Small image detected. For best quality, consider using a larger image (400x400+ pixels).'
      } else if (width > 2000 || height > 2000) {
        guidanceMessage = 'Very large image detected. This will be automatically optimized for better performance.'
      } else if (width !== height) {
        guidanceMessage = 'Non-square image detected. This will be automatically cropped to square format for optimal display.'
      } else {
        guidanceMessage = 'Great! Your image meets recommended standards for optimal performance.'
      }
      
      // Show guidance but allow upload
      if (guidanceMessage) {
        showImageOptimizationGuidance(guidanceMessage)
      }
      
      // Create preview and allow upload
      const url = URL.createObjectURL(file)
      setSelectedFile(file)
      setPreviewUrl(url)
      setImageRotation(0)
      setImageScale(1)
      setImageCrop({ x: 0, y: 0 })
    }
    
    img.onerror = () => {
      showImageOptimizationGuidance('Unable to read image. Please try another file.')
      setSelectedFile(null)
      setPreviewUrl('')
    }
    
    // Set the source to trigger onload
    img.src = URL.createObjectURL(file)
  }

  const handleDragOver = (e: React.DragEvent) => {
    e.preventDefault()
    setIsDragOver(true)
  }

  const handleDragLeave = (e: React.DragEvent) => {
    e.preventDefault()
    setIsDragOver(false)
  }

  const handleDrop = (e: React.DragEvent) => {
    e.preventDefault()
    setIsDragOver(false)
    
    const files = e.dataTransfer.files
    if (files.length > 0) {
      const file = files[0]
      handleFileValidation(file)
    }
  }

  const handleImageError = (event: React.SyntheticEvent<HTMLImageElement, Event>) => {
    console.error('Image failed to load:', event.currentTarget.src)
    setImageError('Failed to load image. Please try another file.')
    setPreviewUrl('')
    setSelectedFile(null)
  }

  const rotateImage = () => {
    setImageRotation((prev) => (prev + 90) % 360)
  }

  const zoomIn = () => {
    setImageScale((prev) => Math.min(prev + 0.1, 2))
  }

  const zoomOut = () => {
    setImageScale((prev) => Math.max(prev - 0.1, 0.5))
  }

  const handleMouseDown = (e: React.MouseEvent) => {
    if (previewUrl) {
      setIsDragging(true)
      setDragStart({ x: e.clientX - imageCrop.x, y: e.clientY - imageCrop.y })
    }
  }

  const handleMouseMove = (e: React.MouseEvent) => {
    if (isDragging && previewUrl) {
      const newX = e.clientX - dragStart.x
      const newY = e.clientY - dragStart.y
      setImageCrop({ x: newX, y: newY })
    }
  }

  const handleMouseUp = () => {
    setIsDragging(false)
  }

  const handleTouchStart = (e: React.TouchEvent) => {
    if (previewUrl && e.touches.length === 1) {
      const touch = e.touches[0]
      setIsDragging(true)
      setDragStart({ x: touch.clientX - imageCrop.x, y: touch.clientY - imageCrop.y })
    }
  }

  const handleTouchMove = (e: React.TouchEvent) => {
    if (isDragging && previewUrl && e.touches.length === 1) {
      e.preventDefault()
      const touch = e.touches[0]
      const newX = touch.clientX - dragStart.x
      const newY = touch.clientY - dragStart.y
      setImageCrop({ x: newX, y: newY })
    }
  }

  const handleTouchEnd = () => {
    setIsDragging(false)
  }

  const resetImage = () => {
    setImageRotation(0)
    setImageScale(1)
    setImageCrop({ x: 0, y: 0 })
  }

  const openProfileModal = () => {
    setShowProfileModal(true)
    // Initialize temp states with current values
    setTempImageFile(selectedFile)
    setTempPreviewUrl(previewUrl)
    setTempImageRotation(imageRotation)
    setTempImageScale(imageScale)
    setTempImageCrop(imageCrop)
    setTempImageError('')
  }

  const closeProfileModal = () => {
    setShowProfileModal(false)
    // Reset temp states
    setTempImageFile(null)
    setTempPreviewUrl('')
    setTempImageRotation(0)
    setTempImageScale(1)
    setTempImageCrop({ x: 0, y: 0 })
    setTempImageError('')
  }

  const handleModalFileSelect = (event: React.ChangeEvent<HTMLInputElement>) => {
    console.log('handleModalFileSelect called with files:', event.target.files)
    const file = event.target.files?.[0]
    if (file) {
      console.log('File selected:', file.name, file.size, file.type)
      handleModalFileValidation(file)
    } else {
      console.log('No file selected')
    }
  }

  // Function to show comprehensive modal image validation error
  const showModalImageValidationError = (error: string) => {
    const comprehensiveError = `${error}\n\nGlobal Standards:\n• Must be square (1:1 aspect ratio)\n• Size: 400x400 to 1200x1200 pixels\n• Maximum file size: 5MB\n• Formats: JPG, JPEG, PNG only`
    setTempImageError(comprehensiveError)
  }

  // Function to show helpful modal image optimization guidance
  const showModalImageOptimizationGuidance = (message: string) => {
    const guidance = `${message}\n\nOptimization Tips:\n• Square images work best (1:1 aspect ratio)\n• Recommended size: 400x400 to 1200x1200 pixels\n• Keep file size under 5MB for faster loading\n• JPG/PNG formats are optimized automatically`
    setTempImageError(guidance)
  }

  const handleModalFileValidation = (file: File) => {
    // Reset previous errors
    setTempImageError('')
    
    // Check if it's an image file
    if (!file.type.startsWith('image/')) {
      showModalImageOptimizationGuidance('Please select an image file.')
      return
    }
    
    // Check file size (warn if over 10MB for performance)
    if (file.size > 10 * 1024 * 1024) {
      showModalImageOptimizationGuidance('Large file detected. For best performance, consider using a smaller image.')
      // Still allow the upload, just warn
    }
    
    // Check image dimensions and provide guidance
    const img = new Image()
    img.onload = () => {
      const { width, height } = img
      
      // Provide helpful guidance based on image characteristics
      let guidanceMessage = ''
      
      if (width < 200 || height < 200) {
        guidanceMessage = 'Small image detected. For best quality, consider using a larger image (400x400+ pixels).'
      } else if (width > 2000 || height > 2000) {
        guidanceMessage = 'Very large image detected. This will be automatically optimized for better performance.'
      } else if (width !== height) {
        guidanceMessage = 'Non-square image detected. This will be automatically cropped to square format for optimal display.'
      } else {
        guidanceMessage = 'Great! Your image meets recommended standards for optimal performance.'
      }
      
      // Show guidance but allow upload
      if (guidanceMessage) {
        showModalImageOptimizationGuidance(guidanceMessage)
      }
      
      // Create preview and allow upload
      const url = URL.createObjectURL(file)
      console.log('Setting temp image file:', file.name)
      setTempImageFile(file)
      setTempPreviewUrl(url)
      setTempImageRotation(0)
      setTempImageScale(1)
      setTempImageCrop({ x: 0, y: 0 })
      console.log('Temp image file set successfully')
    }
    
    img.onerror = () => {
      showModalImageOptimizationGuidance('Unable to read image. Please try another file.')
      setTempImageFile(null)
      setTempPreviewUrl('')
    }
    
    // Set the source to trigger onload
    img.src = URL.createObjectURL(file)
  }

  const handleModalDragOver = (e: React.DragEvent) => {
    e.preventDefault()
  }

  const handleModalDragLeave = (e: React.DragEvent) => {
    e.preventDefault()
  }

  const handleModalDrop = (e: React.DragEvent) => {
    e.preventDefault()
    
    const files = e.dataTransfer.files
    if (files.length > 0) {
      const file = files[0]
      handleModalFileValidation(file)
    }
  }

  const handleModalMouseDown = (e: React.MouseEvent) => {
    if (tempPreviewUrl) {
      setIsTempDragging(true)
      setTempDragStart({ x: e.clientX - tempImageCrop.x, y: e.clientY - tempImageCrop.y })
    }
  }

  const handleModalMouseMove = (e: React.MouseEvent) => {
    if (isTempDragging && tempPreviewUrl) {
      const newX = e.clientX - tempDragStart.x
      const newY = e.clientY - tempDragStart.y
      setTempImageCrop({ x: newX, y: newY })
    }
  }

  const handleModalMouseUp = () => {
    setIsTempDragging(false)
  }

  const handleModalTouchStart = (e: React.TouchEvent) => {
    if (tempPreviewUrl && e.touches.length === 1) {
      const touch = e.touches[0]
      setIsTempDragging(true)
      setTempDragStart({ x: touch.clientX - tempImageCrop.x, y: touch.clientY - tempImageCrop.y })
    }
  }

  const handleModalTouchMove = (e: React.TouchEvent) => {
    if (isTempDragging && tempPreviewUrl && e.touches.length === 1) {
      e.preventDefault()
      const touch = e.touches[0]
      const newX = touch.clientX - tempDragStart.x
      const newY = touch.clientY - tempDragStart.y
      setTempImageCrop({ x: newX, y: newY })
    }
  }

  const handleModalTouchEnd = () => {
    setIsTempDragging(false)
  }

  const rotateTempImage = () => {
    setTempImageRotation((prev) => (prev + 90) % 360)
  }

  const zoomInTempImage = () => {
    setTempImageScale((prev) => Math.min(prev + 0.1, 2))
  }

  const zoomOutTempImage = () => {
    setTempImageScale((prev) => Math.max(prev - 0.1, 0.5))
  }

  const resetTempImage = () => {
    setTempImageRotation(0)
    setTempImageScale(1)
    setTempImageCrop({ x: 0, y: 0 })
  }

  const saveProfileChangesFromModal = async () => {
    console.log('saveProfileChangesFromModal called with tempImageFile:', tempImageFile)
    if (tempImageFile) {
      try {
        setIsLoading(true)
        console.log('Starting upload from modal...')
        
        // Upload the photo directly from the modal
        await uploadPhoto(tempImageFile)
        
        // Close the modal after successful upload
        closeProfileModal()
        
        // Clear temp states
        setTempImageFile(null)
        setTempPreviewUrl('')
        setTempImageRotation(0)
        setTempImageScale(1)
        setTempImageCrop({ x: 0, y: 0 })
        setTempImageError('')
        
      } catch (error: any) {
        console.error('Error saving profile changes:', error)
        setMessage('Error saving profile changes: ' + (error.message || 'Unknown error'))
        setMessageType('error')
      } finally {
        setIsLoading(false)
      }
    } else {
      console.log('No temp image file to upload')
      setMessage('Please select an image to upload')
      setMessageType('error')
    }
  }

  const removeSelectedImage = () => {
    setSelectedFile(null)
    setPreviewUrl('')
    setImageError('')
    setImageRotation(0)
    setImageScale(1)
    setImageCrop({ x: 0, y: 0 })
    if (fileInputRef.current) {
      fileInputRef.current.value = ''
    }
  }

  const uploadPhoto = async (file: File) => {
    if (!currentUser || !currentUser.id) {
      console.error('No current user found for upload:', currentUser)
      setMessage('No user found. Please log in again.')
      setMessageType('error')
      return
    }
    
    try {
      setIsLoading(true)
      console.log('Starting profile photo upload:', { file, currentUser })
      
      const formData = new FormData()
      formData.append('profile_pic', file)
      console.log('FormData created with file:', file.name)
      console.log('FormData entries:', Array.from(formData.entries()))

      // Use the new persistent endpoint
      console.log('Calling uploadProfilePic API...')
      console.log('API URL will be:', `/users/${currentUser.id}/upload-profile-pic`)
      
      const response = await profileAPI.uploadProfilePic(currentUser.id.toString(), formData)
      console.log('API response received:', response)

      if (response.data.status === 'success') {
        console.log('Upload successful, updating profile data')
        console.log('Profile pic path:', response.data.profile_pic)
        
        // Update local state with the new profile picture path
        setProfileData(prev => ({
          ...prev,
          avatar: response.data.profile_pic
        }))
        setMessage('Profile picture uploaded successfully!')
        setMessageType('success')
        
        // Clear the selected file and preview
        setSelectedFile(null)
        setPreviewUrl('')
        
        // Refresh profile data to ensure consistency with database
        await fetchProfileData()
      } else {
        console.log('Upload failed:', response.data.message)
        setMessage(response.data.message || 'Failed to upload profile picture')
        setMessageType('error')
      }
    } catch (error: any) {
      console.error('Profile picture upload error:', error)
      console.error('Error details:', {
        message: error.message,
        response: error.response?.data,
        status: error.response?.status,
        statusText: error.response?.statusText
      })
      
      let errorMessage = 'Error uploading profile picture'
      if (error.response?.data?.message) {
        errorMessage = error.response.data.message
      } else if (error.message) {
        errorMessage = error.message
      }
      
      setMessage(errorMessage)
      setMessageType('error')
    } finally {
      setIsLoading(false)
    }
  }

  const removeProfilePhoto = async () => {
    if (!profileData.avatar) return
    
    if (!window.confirm('Are you sure you want to remove your profile photo?')) {
      return
    }

    try {
      setIsLoading(true)
      const response = await profileAPI.removePhoto()
      
      if (response.data.status === 'success') {
        setProfileData(prev => ({
          ...prev,
          avatar: ''
        }))
        setMessage('Profile photo removed successfully!')
        setMessageType('success')
        // Refresh profile data to ensure consistency
        await fetchProfileData()
        // Close the modal after successful removal
        closeProfileModal()
      } else {
        setMessage(response.data.message || 'Failed to remove profile photo')
        setMessageType('error')
      }
    } catch (error) {
      console.error('Error removing profile photo:', error)
      setMessage('Error removing profile photo')
      setMessageType('error')
    } finally {
      setIsLoading(false)
    }
  }

  // Social links are now handled directly in the input onChange handlers

  // Function to clear unsaved changes flag
  const clearUnsavedChangesFlag = () => {
    setHasUnsavedChangesFlag(false)
    localStorage.removeItem('editingSocialLinks')
    localStorage.removeItem('editingCustomLinks')
  }

  // Enhanced save function for social links with validation
  const saveSocialLinks = async () => {
    if (!currentUser) return
    
    // Validate all URLs before saving
    const invalidUrls = Object.entries(editingSocialLinks)
      .filter(([key, url]) => url.trim() && !validateUrl(url))
      .map(([key]) => key)

    if (invalidUrls.length > 0) {
      setMessage(`Please fix invalid URLs: ${invalidUrls.join(', ')}`)
      setMessageType('error')
      return
    }

    // Validate custom links
    const invalidCustomUrls = editingCustomLinks
      .filter(link => link.url.trim() && !validateUrl(link.url))
      .map(link => link.title)

    if (invalidCustomUrls.length > 0) {
      setMessage(`Please fix invalid custom link URLs: ${invalidCustomUrls.join(', ')}`)
      setMessageType('error')
      return
    }

    try {
      setIsLoading(true)
      
      const socialLinksData = {
        instagram: editingSocialLinks.instagram || '',
        twitter: editingSocialLinks.twitter || '',
        linkedin: editingSocialLinks.linkedin || '',
        github: editingSocialLinks.github || '',
        youtube: editingSocialLinks.youtube || '',
        website: editingSocialLinks.website || '',
        custom_links: editingCustomLinks.map(link => ({
          title: link.title,
          url: link.url
        }))
      }
      
      const response = await socialLinksAPI.updateUserSocialLinks(currentUser.id.toString(), socialLinksData)
      
      if (response.data.status === 'success') {
        // Update social links with new values
        setSocialLinks({ ...editingSocialLinks })
        setCustomLinks(editingCustomLinks.map(link => ({ ...link })))
        
        setMessage('Social links saved successfully!')
        setMessageType('success')
        
        // Clear the form inputs (empty fields)
        setEditingSocialLinks({
          instagram: '',
          twitter: '',
          linkedin: '',
          github: '',
          youtube: '',
          website: ''
        })
        setEditingCustomLinks([])
        
        // Clear localStorage and unsaved changes flag after successful save
        clearUnsavedChangesFlag()
        
        // Refresh data to ensure persistence
        await fetchSocialLinks()
      } else {
        setMessage(response.data.message || 'Failed to save social links')
        setMessageType('error')
      }
    } catch (error: any) {
      console.error('Error saving social links:', error)
      setMessage(error.response?.data?.message || 'Failed to save social links')
      setMessageType('error')
    } finally {
      setIsLoading(false)
    }
  }

  // Enhanced partnership functions
  const handlePartnershipSubmit = async () => {
    if (!partnershipForm.partner_name.trim()) {
      setMessage('Partner name is required')
      setMessageType('error')
      return
    }

    if (!partnershipForm.description.trim()) {
      setMessage('Description is required')
      setMessageType('error')
      return
    }

    if (partnershipForm.website && !partnershipForm.website.trim().startsWith('http')) {
      setMessage('Website URL must start with http:// or https://')
      setMessageType('error')
      return
    }

    setIsLoading(true)
    try {
      let response
      if (editingPartnership) {
        response = await partnershipsAPI.updatePartnership({
          id: editingPartnership.id,
          ...partnershipForm
        })
      } else {
        response = await partnershipsAPI.addPartnership(partnershipForm)
      }

      if (response.data.status === 'success') {
        setMessage(editingPartnership ? 'Partnership updated successfully!' : 'Partnership created successfully!')
        setMessageType('success')
        setShowPartnershipModal(false)
        resetPartnershipForm()
        await fetchPartnerships() // Refresh data to ensure persistence
      } else {
        setMessage(response.data.message || 'Error saving partnership')
        setMessageType('error')
      }
    } catch (error: any) {
      console.error('Error saving partnership:', error)
      setMessage(error.response?.data?.message || 'Error saving partnership')
      setMessageType('error')
    } finally {
      setIsLoading(false)
    }
  }

  const handlePartnershipDelete = async (partnershipId: string) => {
    if (!window.confirm('Are you sure you want to delete this partnership?')) {
      return
    }

    setIsLoading(true)
    try {
      const response = await partnershipsAPI.deletePartnership(partnershipId)
      if (response.data.status === 'success') {
        setMessage('Partnership deleted successfully!')
        setMessageType('success')
        await fetchPartnerships() // Refresh data to ensure persistence
      } else {
        setMessage(response.data.message || 'Error deleting partnership')
        setMessageType('error')
      }
    } catch (error: any) {
      console.error('Error deleting partnership:', error)
      setMessage(error.response?.data?.message || 'Error deleting partnership')
      setMessageType('error')
    } finally {
      setIsLoading(false)
    }
  }

  const handleEditPartnership = (partnership: Partnership) => {
    setEditingPartnership(partnership)
    setPartnershipForm({
      partner_name: partnership.partner_name,
      partner_logo: partnership.partner_logo,
      description: partnership.description,
      website: partnership.website,
      start_date: partnership.start_date || '',
      end_date: partnership.end_date || ''
    })
    setShowPartnershipModal(true)
  }

  const resetPartnershipForm = () => {
    setPartnershipForm({
      partner_name: '',
      partner_logo: '',
      description: '',
      website: '',
      start_date: '',
      end_date: ''
    })
    setEditingPartnership(null)
  }

  const addCustomLink = () => {
    if (newCustomLink.title.trim() && newCustomLink.url.trim()) {
      const newLink = {
        id: `custom-${Date.now()}`,
        title: newCustomLink.title,
        url: newCustomLink.url
      }
      setEditingCustomLinksWithPersistence((prev: Array<{ id: string, title: string, url: string }>) => [...prev, newLink])
      setNewCustomLink({ title: '', url: '' })
      setShowAddLinkModal(false)
    }
  }

  const removeCustomLink = (id: string) => {
    setEditingCustomLinksWithPersistence((prev: Array<{ id: string, title: string, url: string }>) => prev.filter(link => link.id !== id))
  }

  const editCustomLink = (id: string) => {
    const link = editingCustomLinks.find(l => l.id === id) || customLinks.find(l => l.id === id)
    if (link) {
      setNewCustomLink({ title: link.title, url: link.url })
      setEditingLink(id)
      setShowAddLinkModal(true)
    }
  }

  const updateCustomLink = () => {
    if (editingLink && newCustomLink.title.trim() && newCustomLink.url.trim()) {
      setEditingCustomLinksWithPersistence((prev: Array<{ id: string, title: string, url: string }>) => prev.map(link => 
        link.id === editingLink 
          ? { ...link, title: newCustomLink.title, url: newCustomLink.url }
          : link
      ))
      setNewCustomLink({ title: '', url: '' })
      setEditingLink(null)
      setShowAddLinkModal(false)
    }
  }

  const copyToClipboard = async (text: string) => {
    try {
      await navigator.clipboard.writeText(text)
      setMessage('Copied to clipboard!')
      setMessageType('success')
    } catch (error) {
      setMessage('Failed to copy to clipboard')
      setMessageType('error')
    }
  }

  // Drag and drop functionality removed - social links now use independent input fields

  const generateQRCode = async () => {
    if (!currentUser) return
    
    try {
      setIsLoading(true)
      console.log('Generating QR code with latest profile data:', {
        full_name: currentUser.full_name,
        username: currentUser.username,
        tagline: profileData.tagline,
        location: profileData.location,
        bio: profileData.bio
      })
      
      // Generate the profile URL for the QR code
      const profileUrl = generatePublicProfileUrl(profileData.username || currentUser.username)
      setQrCodeData(profileUrl)
      setShowQRCode(true)
      setMessage('QR Code generated successfully with latest profile information!')
      setMessageType('success')
    } catch (error) {
      console.error('QR Code generation error:', error)
      setMessage('Error generating QR code')
      setMessageType('error')
    } finally {
      setIsLoading(false)
    }
  }

  const downloadQRCode = () => {
    if (qrCodeData) {
      try {
        // Get the QR code SVG element
        const qrCodeElement = document.getElementById('qr-code-svg')
        if (qrCodeElement) {
          // Create a canvas to convert SVG to PNG
          const canvas = document.createElement('canvas')
          const ctx = canvas.getContext('2d')
          const svgData = new XMLSerializer().serializeToString(qrCodeElement)
          const img = new Image()
          
          img.onload = () => {
            canvas.width = 300
            canvas.height = 300
            ctx?.drawImage(img, 0, 0, 300, 300)
            
            // Download the PNG
            const link = document.createElement('a')
            link.download = `qr-code-${profileData.username || 'profile'}.png`
            link.href = canvas.toDataURL('image/png')
            document.body.appendChild(link)
            link.click()
            document.body.removeChild(link)
            
            setMessage('QR Code downloaded successfully!')
            setMessageType('success')
          }
          
          img.src = 'data:image/svg+xml;base64,' + btoa(unescape(encodeURIComponent(svgData)))
        } else {
          setMessage('QR Code element not found')
          setMessageType('error')
        }
      } catch (error) {
        console.error('Error downloading QR code:', error)
        setMessage('Error downloading QR code')
        setMessageType('error')
      }
    } else {
      setMessage('No QR code to download')
      setMessageType('error')
    }
  }

  const shareQRCode = async () => {
    if (navigator.share) {
      try {
        await navigator.share({
          title: 'My LinkSphere Profile',
          text: `Check out my profile: ${profileData.full_name || currentUser?.full_name}`,
          url: qrCodeData
        })
        setMessage('Profile shared successfully!')
        setMessageType('success')
      } catch (error) {
        console.log('Error sharing:', error)
        // Fallback to copy link
        copyToClipboard(qrCodeData)
        setMessage('Profile link copied to clipboard!')
        setMessageType('success')
      }
    } else {
      // Fallback for browsers that don't support Web Share API
      copyToClipboard(qrCodeData)
      setMessage('Profile link copied to clipboard!')
      setMessageType('success')
    }
  }

  const clearMessage = () => {
    setTimeout(() => setMessage(''), 5000)
  }

  useEffect(() => {
    if (message) {
      clearMessage()
    }
  }, [message])

  // Auto-regenerate QR code when profile data changes
  useEffect(() => {
    if (showQRCode && qrCodeData) {
      // Update QR code data with latest username
      const profileUrl = generatePublicProfileUrl(profileData.username || currentUser?.username)
      if (profileUrl !== qrCodeData) {
        setQrCodeData(profileUrl)
      }
    }
  }, [profileData.username, currentUser?.username])

  // Refresh data when switching to preview tab to ensure real-time data
  useEffect(() => {
    if (activeTab === 'preview') {
      // Only refresh data if there are no unsaved changes to prevent data loss
      if (shouldFetchSocialLinks()) {
        // Refresh all data to ensure mobile preview shows latest information
        fetchProfileData()
        fetchSocialLinks()
        fetchPartnerships()
      }
    }
  }, [activeTab])

  // Refresh data when switching to other tabs that need fresh data
  useEffect(() => {
    if (activeTab === 'basic-info') {
      fetchProfileData()
    } else if (activeTab === 'links-media') {
      // Only fetch social links if there are no unsaved changes
      // This prevents overwriting user input when switching tabs
      if (shouldFetchSocialLinks()) {
        fetchSocialLinks()
      } else {
        // Restore editing state from localStorage if there are unsaved changes
        restoreEditingStateFromStorage()
      }
    } else if (activeTab === 'partnerships') {
      fetchPartnerships()
    } else if (activeTab === 'qr-code') {
      // Auto-generate QR code when switching to QR Code tab to ensure latest data
      if (!showQRCode) {
        console.log('Auto-generating QR code when switching to QR Code tab')
        generateQRCode()
      }
    }
  }, [activeTab])

  // Initialize editing state with current profile data
  const initializeEditingState = () => {
    setEditingProfileData({
      full_name: currentUser?.full_name || '',
      username: currentUser?.username || '',
      tagline: profileData.tagline,
      location: profileData.location,
      bio: profileData.bio,
      website: profileData.website
    })

    setEditingSocialLinks({ ...socialLinks })
    setEditingCustomLinks(customLinks.map(link => ({ ...link })))
    
    // Clear localStorage and unsaved changes flag when initializing with saved data
    clearUnsavedChangesFlag()
  }

  // Handle edit button click - populate editing state with current data
  const handleEditClick = () => {
    initializeEditingState()
  }

  // Function to sync editing state with backend data (useful for form reset)
  const syncEditingStateWithBackend = () => {
    setEditingSocialLinks({ ...socialLinks })
    setEditingCustomLinks(customLinks.map(link => ({ ...link })))
    
    // Clear localStorage and unsaved changes flag when syncing with backend data
    clearUnsavedChangesFlag()
  }

  // Function to check if there are unsaved changes
  const hasUnsavedChanges = () => {
    const hasChanges = localStorage.getItem('editingSocialLinks') || localStorage.getItem('editingCustomLinks')
    setHasUnsavedChangesFlag(!!hasChanges)
    return hasChanges
  }

  // Function to save current editing state to localStorage before page switch
  const saveEditingStateToStorage = () => {
    localStorage.setItem('editingSocialLinks', JSON.stringify(editingSocialLinks))
    localStorage.setItem('editingCustomLinks', JSON.stringify(editingCustomLinks))
  }

  // Function to get the current display state (editing state if available, otherwise saved state)
  const getCurrentDisplayState = () => {
    const hasLocalChanges = localStorage.getItem('editingSocialLinks') || localStorage.getItem('editingCustomLinks')
    if (hasLocalChanges) {
      return {
        socialLinks: editingSocialLinks,
        customLinks: editingCustomLinks
      }
    }
    return {
      socialLinks: socialLinks,
      customLinks: customLinks
    }
  }

  // Function to validate URL format
  const validateUrl = (url: string): boolean => {
    if (!url.trim()) return true // Empty URLs are valid (optional)
    try {
      new URL(url)
      return true
    } catch {
      return false
    }
  }

  // Function to get URL validation status for real-time feedback
  const getUrlValidationStatus = (url: string) => {
    if (!url.trim()) return 'empty' // No validation needed for empty
    if (validateUrl(url)) return 'valid'
    return 'invalid'
  }

  // Add event listener for page visibility change to save state
  useEffect(() => {
    const handleBeforeUnload = () => {
      saveEditingStateToStorage()
    }

    const handleVisibilityChange = () => {
      if (document.hidden) {
        saveEditingStateToStorage()
      }
    }

    window.addEventListener('beforeunload', handleBeforeUnload)
    document.addEventListener('visibilitychange', handleVisibilityChange)

    return () => {
      window.removeEventListener('beforeunload', handleBeforeUnload)
      document.removeEventListener('visibilitychange', handleVisibilityChange)
    }
  }, [editingSocialLinks, editingCustomLinks])

  // Update flag when editing state changes
  useEffect(() => {
    const hasChanges = Object.values(editingSocialLinks).some(url => url.trim()) || editingCustomLinks.length > 0
    setHasUnsavedChangesFlag(hasChanges)
  }, [editingSocialLinks, editingCustomLinks])

  // Reset editing state to empty (after successful save)
  const resetEditingState = () => {
    setEditingProfileData({
      full_name: currentUser?.full_name || '',
      username: currentUser?.username || '',
      tagline: '',
      location: '',
      bio: '',
      website: ''
    })

    setEditingSocialLinks({
      instagram: '',
      twitter: '',
      linkedin: '',
      github: '',
      youtube: '',
      website: ''
    })
    setEditingCustomLinks([])
    
    // Clear localStorage and unsaved changes flag after successful save
    clearUnsavedChangesFlag()
  }

  // Helper function to safely check if we should fetch social links
  const shouldFetchSocialLinks = () => {
    return !hasUnsavedChangesFlag && !hasUnsavedChanges()
  }

  // Helper function to restore editing state from localStorage
  const restoreEditingStateFromStorage = () => {
    const savedSocialLinks = localStorage.getItem('editingSocialLinks')
    const savedCustomLinks = localStorage.getItem('editingCustomLinks')
    
    if (savedSocialLinks) {
      setEditingSocialLinks(JSON.parse(savedSocialLinks))
    }
    if (savedCustomLinks) {
      setEditingCustomLinks(JSON.parse(savedCustomLinks))
    }
    
    // Update the flag
    setHasUnsavedChangesFlag(!!(savedSocialLinks || savedCustomLinks))
  }

  return (
    <div className="container-responsive space-responsive">
      {/* Header with Profile Picture */}
      <div className="bg-white rounded-lg shadow-sm border border-gray-200 padding-responsive">
        <div className="flex flex-col lg:flex-row lg:items-start space-y-6 lg:space-y-0 lg:space-x-8">
          {/* Profile Picture Section */}
          <div className="flex flex-col items-center lg:items-start space-y-4">
            <div className="relative">
              {/* Profile Picture Display - Now Clickable */}
              <div 
                className="w-24 h-24 sm:w-32 sm:h-32 lg:w-40 lg:h-40 bg-gray-200 rounded-full flex items-center justify-center overflow-hidden border-4 border-white shadow-lg cursor-pointer hover:shadow-xl hover:scale-105 transition-all duration-200 group"
                onClick={openProfileModal}
              >
                {previewUrl ? (
                  <img 
                    src={previewUrl} 
                    alt="Profile Preview" 
                    className="w-full h-full object-cover"
                    onError={handleImageError}
                  />
                ) : profileData.avatar ? (
                  <img 
                    src={generateBackendUrl(`serve_image.php?path=${encodeURIComponent(profileData.avatar)}&t=${Date.now()}`)}
                    alt="Profile" 
                    className="w-full h-full object-cover"
                    onError={handleImageError}
                    onLoad={() => console.log('Profile image loaded successfully:', profileData.avatar)}
                  />
                ) : (
                  <span className="text-xl sm:text-2xl font-bold text-gray-600">
                    {currentUser?.full_name?.charAt(0) || 'U'}
                  </span>
                )}
                
                {/* Hover Overlay */}
                <div className="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-20 transition-all duration-200 flex items-center justify-center">
                  <div className="opacity-0 group-hover:opacity-100 transition-opacity duration-200">
                    <Camera className="w-8 h-8 sm:w-10 sm:h-10 lg:w-12 lg:h-12 text-white" />
                  </div>
                </div>
              </div>
              
              {/* Click Hint */}
              <p className="text-xs text-gray-500 text-center mt-2 lg:text-left">
                Click to upload or edit photo
              </p>
            </div>
            

          </div>

          {/* Header Content */}
          <div className="flex-1">
            <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between space-y-4 sm:space-y-0">
              <div>
                <h1 className="text-xl sm:text-2xl font-bold text-gray-900">Profile Management</h1>
                <p className="text-gray-600 mt-1 text-sm sm:text-base">
                  Customize your public profile and manage your social links
                </p>
              </div>
            </div>
            
            {/* Error Message for Profile Picture */}
            {imageError && (
              <div className="mt-4 text-sm text-red-600 flex items-center space-x-2 animate-fade-in">
                <AlertCircle className="w-4 h-4" />
                <span>{imageError}</span>
              </div>
            )}
          </div>
        </div>
      </div>

      {/* Message Display */}
      {message && (
        <div className={`p-4 rounded-lg flex items-center space-x-2 ${
          messageType === 'success' 
            ? 'bg-green-50 text-green-800 border border-green-200' 
            : 'bg-red-50 text-red-800 border border-red-200'
        }`}>
          {messageType === 'success' ? (
            <Check className="w-5 h-5 text-green-600" />
          ) : (
            <AlertCircle className="w-5 h-5 text-red-600" />
          )}
          <span>{message}</span>
        </div>
      )}

      {/* Tabs */}
      <div className="bg-white rounded-lg shadow-sm border border-gray-200">
        <div className="border-b border-gray-200">
          <nav className="-mb-px flex tab-nav-responsive px-4 sm:px-6 overflow-x-auto">
            {tabs.map((tab) => (
              <button
                key={tab.id}
                onClick={() => handleTabChange(tab.id)}
                className={`tab-button-responsive border-b-2 font-medium whitespace-nowrap flex items-center space-x-2 ${
                  activeTab === tab.id
                    ? 'border-primary-500 text-primary-600'
                    : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'
                }`}
              >
                <tab.icon className="w-4 h-4" />
                <span>{tab.name}</span>
                {/* Show unsaved changes indicator for Links & Media tab */}
                {tab.id === 'links-media' && (() => {
                  const hasUnsavedChanges = localStorage.getItem('editingSocialLinks') || localStorage.getItem('editingCustomLinks')
                  return hasUnsavedChanges ? (
                    <span className="inline-flex items-center px-1.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800 ml-2">
                      <span className="w-1.5 h-1.5 bg-yellow-400 rounded-full mr-1"></span>
                      Unsaved
                    </span>
                  ) : null
                })()}
              </button>
            ))}
          </nav>
        </div>

        <div className="padding-responsive">
          {/* Basic Info Tab */}
          {activeTab === 'basic-info' && (
            <div className="space-responsive">
              <h3 className="text-lg font-medium text-gray-900">Basic Information</h3>
              <p className="text-sm text-gray-600 mb-4">
                Full Name and Username are managed in your account settings. Tagline, Location, and Bio are saved to your profile but not displayed on the frontend.
              </p>
              
              <div className="form-grid-responsive">
                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Full Name
                  </label>
                  <input
                    type="text"
                    value={currentUser?.full_name || ''}
                    className="input-field input-responsive bg-gray-50 cursor-not-allowed"
                    placeholder="Enter your full name"
                    readOnly
                    disabled
                  />
                  <p className="text-xs text-gray-500 mt-1">Full name is managed in your account settings</p>
                </div>
                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Username
                  </label>
                  <input
                    type="text"
                    value={currentUser?.username || ''}
                    className="input-field input-responsive bg-gray-50 cursor-not-allowed"
                    placeholder="Choose a username"
                    readOnly
                    disabled
                  />
                  <p className="text-xs text-gray-500 mt-1">Username is managed in your account settings</p>
                </div>
                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Tagline
                  </label>
                  <input
                    type="text"
                    value={editingProfileData.tagline}
                    onChange={(e) => handleInputChange('tagline', e.target.value)}
                    className="input-field input-responsive"
                    placeholder="Your professional tagline"
                  />
                </div>
                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Location
                  </label>
                  <div className="relative">
                    <input
                      type="text"
                      value={editingProfileData.location}
                      onChange={(e) => handleInputChange('location', e.target.value)}
                      className="input-field input-responsive pl-10"
                      placeholder="City, Country"
                    />
                    <MapPin className="w-5 h-5 text-gray-400 absolute left-3 top-1/2 transform -translate-y-1/2" />
                  </div>
                </div>
                <div className="md:col-span-2">
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Bio
                  </label>
                  <textarea
                    rows={4}
                    value={editingProfileData.bio}
                    onChange={(e) => handleInputChange('bio', e.target.value)}
                    className="input-field input-responsive"
                    placeholder="Tell people about yourself..."
                  />
                </div>
              </div>
              <div className="flex justify-end space-x-3">
                <button 
                  onClick={initializeEditingState}
                  className="btn-outline inline-flex items-center justify-center button-responsive"
                >
                  <RotateCcw className="w-4 h-4 mr-2" />
                  Reset Form
                </button>
                <button 
                  onClick={handleSaveProfile}
                  disabled={isLoading}
                  className="btn-primary inline-flex items-center justify-center button-responsive w-full sm:w-auto"
                >
                  <Save className="w-4 h-4 mr-2" />
                  {isLoading ? 'Saving...' : 'Save Changes'}
                </button>
              </div>
            </div>
          )}

          {/* Links & Media Tab */}
          {activeTab === 'links-media' && (
            <div className="space-responsive">
              <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between space-y-3 sm:space-y-0">
                <div className="flex items-center space-x-3">
                  <h3 className="text-lg font-medium text-gray-900">Social Links & Media</h3>
                  {/* Show indicator if there are unsaved changes */}
                  {(() => {
                    const hasUnsavedChanges = Object.values(editingSocialLinks).some(url => url.trim()) || editingCustomLinks.length > 0
                    return hasUnsavedChanges ? (
                      <span className="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                        <span className="w-2 h-2 bg-yellow-400 rounded-full mr-1"></span>
                        Unsaved Changes
                      </span>
                    ) : null
                  })()}
                </div>
                <div className="flex flex-col sm:flex-row space-y-2 sm:space-y-0 sm:space-x-3">
                  <button 
                    onClick={() => setShowAddLinkModal(true)}
                    className="btn-outline inline-flex items-center justify-center button-responsive"
                  >
                    <Plus className="w-4 h-4 mr-2" />
                    Add Custom Link
                  </button>
                  <button 
                    onClick={initializeEditingState}
                    className="btn-outline inline-flex items-center justify-center button-responsive"
                  >
                    <RotateCcw className="w-4 h-4 mr-2" />
                    Reset Form
                  </button>
                  <button 
                    onClick={saveSocialLinks}
                    disabled={isLoading}
                    className="btn-primary inline-flex items-center justify-center button-responsive w-full sm:w-auto"
                  >
                    <Save className="w-4 h-4 mr-2" />
                    {isLoading ? 'Saving...' : 'Save Links'}
                  </button>
                </div>
              </div>
              
              {/* Website Field */}
              <div className="border border-gray-200 rounded-lg p-4 bg-gray-50">
                <label className="block text-sm font-medium text-gray-700 mb-2">
                  Website
                </label>
                <input
                  type="url"
                  value={editingProfileData.website}
                  onChange={(e) => handleInputChange('website', e.target.value)}
                  className="input-field input-responsive"
                  placeholder="https://yourwebsite.com"
                />
                <p className="text-xs text-gray-500 mt-1">
                  Your main website or portfolio link
                </p>
              </div>
              
              {/* Social Links Grid */}
              <div className="grid-responsive">
                {platformConfig.map((platform, index) => (
                  <div 
                    key={platform.key}
                    className="border border-gray-200 rounded-lg p-4 transition-all duration-200"
                  >
                    <div className="flex items-center space-x-3 mb-3">
                      <div className={`p-2 rounded-lg ${platform.color} w-fit`}>
                        <platform.icon className="w-5 h-5 text-white" />
                      </div>
                      <div className="flex-1">
                        <h4 className="font-medium text-gray-900">{platform.platform}</h4>
                      </div>
                    </div>
                    
                    <div className="space-y-3">
                      <input
                        type="url"
                        value={editingSocialLinks[platform.key as keyof typeof editingSocialLinks] || ''}
                        onChange={(e) => setEditingSocialLinksWithPersistence(prev => ({
                          ...prev,
                          [platform.key]: e.target.value
                        }))}
                        className={`input-field input-responsive ${
                          getUrlValidationStatus(editingSocialLinks[platform.key as keyof typeof editingSocialLinks] || '') === 'invalid' 
                            ? 'border-red-300 focus:ring-red-500' 
                            : ''
                        }`}
                        placeholder={`Enter your ${platform.platform} URL`}
                      />
                      {/* Show validation feedback */}
                      {editingSocialLinks[platform.key as keyof typeof editingSocialLinks] && 
                       getUrlValidationStatus(editingSocialLinks[platform.key as keyof typeof editingSocialLinks] || '') === 'invalid' && (
                        <p className="text-xs text-red-500">
                          Please enter a valid URL (e.g., https://example.com)
                        </p>
                      )}
                    </div>
                  </div>
                ))}
              </div>

              {/* Custom Links Section */}
              <div className="border-t pt-6">
                <h4 className="font-medium text-gray-900 mb-4">Custom Links</h4>
                <div className="space-y-3">
                  {editingCustomLinks.map((link) => (
                    <div key={link.id} className="flex items-center space-x-3 p-3 border border-gray-200 rounded-lg hover:border-gray-300 transition-colors">
                      <LinkIcon className="w-4 h-4 text-gray-400 flex-shrink-0" />
                      <div className="flex-1 min-w-0">
                        <div className="font-medium text-gray-900 text-sm sm:text-base truncate">{link.title}</div>
                        <div className="text-xs sm:text-sm text-gray-500 truncate">{link.url}</div>
                      </div>
                      <div className="flex items-center space-x-2">
                        <button 
                          onClick={() => copyToClipboard(link.url)}
                          className="text-gray-400 hover:text-gray-600 p-1 rounded"
                          title="Copy URL"
                        >
                          <Copy className="w-4 h-4" />
                        </button>
                        <button 
                          onClick={() => editCustomLink(link.id)}
                          className="text-blue-500 hover:text-blue-700 p-1 rounded"
                          title="Edit"
                        >
                          <Edit className="w-4 h-4" />
                        </button>
                        <button 
                          onClick={() => removeCustomLink(link.id)}
                          className="text-red-500 hover:text-red-700 p-1 rounded"
                          title="Delete"
                        >
                          <Trash2 className="w-4 h-4" />
                        </button>
                      </div>
                    </div>
                  ))}
                </div>
              </div>
            </div>
          )}

          {/* Partnerships & Collaborations Tab */}
          {activeTab === 'partnerships' && (
            <div className="space-responsive">
              <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between space-y-3 sm:space-y-0">
                <h3 className="text-lg font-medium text-gray-900">Partnerships & Collaborations</h3>
                <button 
                  onClick={() => setShowPartnershipModal(true)}
                  className="btn-primary inline-flex items-center justify-center button-responsive w-full sm:w-auto"
                >
                  <Plus className="w-4 h-4 mr-2" />
                  Add Partnership
                </button>
              </div>
              
              {partnerships.length === 0 ? (
                <div className="text-center py-12">
                  <Users className="w-16 h-16 text-gray-300 mx-auto mb-4" />
                  <h3 className="text-lg font-medium text-gray-900 mb-2">No partnerships yet</h3>
                  <p className="text-gray-600 mb-4">Start building your network by adding your first partnership or collaboration.</p>
                  <button 
                    onClick={() => setShowPartnershipModal(true)}
                    className="btn-primary inline-flex items-center justify-center"
                  >
                    <Plus className="w-4 h-4 mr-2" />
                    Add Your First Partnership
                  </button>
                </div>
              ) : (
                <div className="grid-responsive">
                  {partnerships.map((partnership) => (
                    <div key={partnership.id} className="border border-gray-200 rounded-lg p-4 text-center hover:shadow-md transition-shadow relative group">
                      <div className="absolute top-2 right-2 opacity-0 group-hover:opacity-100 transition-opacity">
                        <div className="flex space-x-1">
                          <button
                            onClick={() => handleEditPartnership(partnership)}
                            className="p-1 text-gray-400 hover:text-blue-600 transition-colors"
                            title="Edit partnership"
                          >
                            <Edit className="w-4 h-4" />
                          </button>
                          <button
                            onClick={() => handlePartnershipDelete(partnership.id)}
                            className="p-1 text-gray-400 hover:text-red-600 transition-colors"
                            title="Delete partnership"
                          >
                            <Trash2 className="w-4 h-4" />
                          </button>
                        </div>
                      </div>
                      
                      <div className="w-14 h-14 sm:w-16 sm:h-16 bg-blue-100 rounded-full mx-auto mb-3 flex items-center justify-center overflow-hidden">
                        {partnership.partner_logo ? (
                          partnership.partner_logo.startsWith('data:image') ? (
                            <img 
                              src={partnership.partner_logo} 
                              alt={partnership.partner_name}
                              className="w-full h-full object-cover"
                            />
                          ) : (
                            <span className="text-lg sm:text-xl font-bold text-blue-600">{partnership.partner_logo}</span>
                          )
                        ) : (
                          <span className="text-lg sm:text-xl font-bold text-blue-600">
                            {partnership.partner_name.substring(0, 2).toUpperCase()}
                          </span>
                        )}
                      </div>
                      <h4 className="font-medium text-gray-900 mb-2 text-sm sm:text-base">{partnership.partner_name}</h4>
                      <p className="text-xs sm:text-sm text-gray-600 mb-3">{partnership.description}</p>
                      {partnership.website && (
                        <a 
                          href={partnership.website} 
                          target="_blank" 
                          rel="noopener noreferrer"
                          className="text-blue-600 hover:text-blue-700 text-xs sm:text-sm font-medium"
                        >
                          Visit Website
                        </a>
                      )}
                    </div>
                  ))}
                </div>
              )}
            </div>
          )}

          {/* QR Code Tab */}
          {activeTab === 'qr-code' && (
            <div className="space-responsive">
              <h3 className="text-lg font-medium text-gray-900">QR Code Generator</h3>
              <p className="text-sm text-gray-600 mb-4">
                Generate a QR code for your profile. The QR code will automatically reflect your latest profile information including Full Name, Username, Tagline, Location, and Bio.
              </p>
              <div className="text-center">
                {showQRCode && qrCodeData ? (
                  <div className="space-y-4 sm:space-y-6">
                    <div className="w-40 h-40 sm:w-48 sm:h-48 bg-white rounded-lg mx-auto flex items-center justify-center border border-gray-200 shadow-sm p-4">
                      <QRCodeSVG
                        id="qr-code-svg"
                        value={qrCodeData}
                        size={160}
                        level="M"
                        includeMargin={true}
                        className="w-full h-full"
                      />
                    </div>
                    
                    {/* Profile URL Display */}
                    <div className="bg-gray-50 rounded-lg p-4">
                      <p className="text-sm text-gray-600 mb-2">Your Public Profile URL:</p>
                      <div className="flex items-center justify-center space-x-2">
                        <code className="bg-white px-3 py-2 rounded border text-sm font-mono text-gray-800 break-all">
                          {qrCodeData}
                        </code>
                        <button
                          onClick={() => copyToClipboard(qrCodeData)}
                          className="text-blue-600 hover:text-blue-700 p-1 flex-shrink-0"
                          title="Copy URL"
                        >
                          <Copy className="w-4 h-4" />
                        </button>
                      </div>
                    </div>
                    
                    <div className="space-y-2 sm:space-y-3">
                      <button 
                        onClick={downloadQRCode}
                        className="btn-primary inline-flex items-center justify-center w-full sm:w-auto button-responsive"
                      >
                        <Download className="w-4 h-4 mr-2" />
                        <span className="hidden sm:inline">Download QR Code</span>
                        <span className="sm:hidden">Download</span>
                      </button>
                      <button 
                        onClick={shareQRCode}
                        className="btn-outline inline-flex items-center justify-center w-full sm:w-auto button-responsive"
                      >
                        <Share2 className="w-4 h-4 mr-2" />
                        <span className="hidden sm:inline">Share QR Code</span>
                        <span className="sm:hidden">Share</span>
                      </button>
                    </div>
                  </div>
                ) : (
                  <div className="space-y-4 sm:space-y-6">
                    <QrCode className="w-20 h-20 sm:w-24 sm:w-24 text-gray-400 mx-auto" />
                    <p className="text-gray-600 text-sm sm:text-base">Generate a QR code for your profile</p>
                    <button 
                      onClick={generateQRCode}
                      className="btn-primary button-responsive"
                    >
                      Generate QR Code
                    </button>
                  </div>
                )}
              </div>
            </div>
          )}

          {/* Mobile Preview Tab */}
          {activeTab === 'preview' && (
            <div className="space-responsive">
              <h3 className="text-lg font-medium text-gray-900">Mobile Preview</h3>
              <p className="text-sm text-gray-600 mb-4">
                This preview shows how your profile will appear to visitors on mobile devices. Note: Tagline, Location, and Bio are hidden from the public view but shown here for your reference.
              </p>
              
              <div className="flex justify-center">
                <div className="mobile-container w-full max-w-sm">
                  <div className="bg-gradient-to-br from-blue-500 to-purple-600 p-4 sm:p-6 text-center text-white">
                    <div className="w-16 h-16 sm:w-20 sm:h-20 bg-white bg-opacity-20 rounded-full mx-auto mb-3 sm:mb-4 flex items-center justify-center overflow-hidden">
                      {profileData.avatar ? (
                        <img 
                          src={generateBackendUrl(`serve_image.php?path=${encodeURIComponent(profileData.avatar)}&t=${Date.now()}`)} 
                          alt="Profile" 
                          className="w-full h-full object-cover" 
                        />
                      ) : (
                        <span className="text-xl sm:text-2xl font-bold text-white">
                          {currentUser?.full_name?.charAt(0) || 'U'}
                        </span>
                      )}
                    </div>
                    <h3 className="text-lg sm:text-xl font-bold mb-2">{currentUser?.full_name || 'Your Name'}</h3>
                    <p className="text-blue-100 text-sm sm:text-base mb-1">
                      @{currentUser?.username || 'username'}
                    </p>
                    {/* Show Tagline, Location, and Bio in preview (these are hidden from public view) */}
                    {profileData.tagline && (
                      <p className="text-blue-100 text-sm sm:text-base mb-2">
                        {profileData.tagline}
                      </p>
                    )}
                    {profileData.location && (
                      <div className="flex items-center justify-center space-x-2 mb-2 text-blue-100">
                        <MapPin className="w-3 h-3" />
                        <span className="text-xs sm:text-sm">{profileData.location}</span>
                      </div>
                    )}
                    {profileData.bio && (
                      <p className="text-blue-100 text-xs sm:text-sm leading-relaxed">
                        {profileData.bio}
                      </p>
                    )}
                    {/* Show a note that some fields are hidden from public view */}
                    {(profileData.tagline || profileData.location || profileData.bio) && (
                      <div className="mt-3 p-2 bg-blue-400 bg-opacity-30 rounded-lg">
                        <p className="text-blue-100 text-xs">
                          ⚠️ Tagline, Location, and Bio are hidden from public view
                        </p>
                      </div>
                    )}
                  </div>
                  <div className="p-4 sm:p-6 space-y-2 sm:space-y-3">
                    {/* Edit Profile Button */}
                    <div className="flex justify-center mb-4">
                      <button 
                        onClick={handleEditClick}
                        className="btn-outline button-responsive inline-flex items-center justify-center text-xs"
                      >
                        <Edit className="w-3 h-3 mr-1" />
                        Edit Profile
                      </button>
                    </div>
                    
                    {/* Website Link */}
                    {profileData.website && (
                      <div className="flex items-center space-x-3 p-2 sm:p-3 bg-gray-50 rounded-lg">
                        <Globe className="w-4 h-4 text-gray-400" />
                        <span className="text-xs sm:text-sm font-medium text-gray-900">Website</span>
                      </div>
                    )}
                    
                    {/* Social Links */}
                    {Object.entries(getCurrentDisplayState().socialLinks).map(([key, url]) => {
                      if (url.trim()) {
                        const platform = platformConfig.find(p => p.key === key)
                        if (platform) {
                          return (
                            <a 
                              key={key} 
                              href={url} 
                              target="_blank" 
                              rel="noopener noreferrer"
                              className="flex items-center space-x-3 p-2 sm:p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors cursor-pointer"
                            >
                              <div className={`p-1.5 sm:p-2 rounded-lg ${platform.color}`}>
                                <platform.icon className="w-4 h-4 text-white" />
                              </div>
                              <span className="text-xs sm:text-sm font-medium text-gray-900">{platform.platform}</span>
                            </a>
                          )
                        }
                      }
                      return null
                    })}
                    
                    {/* Custom Links */}
                    {getCurrentDisplayState().customLinks.map((link) => (
                      <a 
                        key={link.id} 
                        href={link.url} 
                        target="_blank" 
                        rel="noopener noreferrer"
                        className="flex items-center space-x-3 p-2 sm:p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors cursor-pointer"
                      >
                        <LinkIcon className="w-3 h-3 sm:w-4 sm:h-4 text-gray-400" />
                        <span className="text-xs sm:text-sm font-medium text-gray-900">{link.title}</span>
                      </a>
                    ))}
                    
                    {/* Partnerships Section */}
                    {partnerships.length > 0 && (
                      <div className="border-t pt-3">
                        <h4 className="text-xs sm:text-sm font-medium text-gray-700 mb-2">Partnerships & Collaborations</h4>
                        <div className="space-y-2">
                          {partnerships.map((partnership) => (
                            <div key={partnership.id} className="flex items-center space-x-3 p-2 bg-gray-50 rounded-lg">
                              <div className="w-6 h-6 bg-blue-100 rounded-full flex items-center justify-center overflow-hidden">
                                {partnership.partner_logo ? (
                                  partnership.partner_logo.startsWith('data:image') ? (
                                    <img 
                                      src={partnership.partner_logo} 
                                      alt={partnership.partner_name} 
                                      className="w-full h-full object-cover"
                                    />
                                  ) : (
                                    <img 
                                      src={generateBackendUrl(partnership.partner_logo)} 
                                      alt={partnership.partner_name} 
                                      className="w-full h-full object-cover"
                                    />
                                  )
                                ) : (
                                  <span className="text-xs font-bold text-blue-600">
                                    {partnership.partner_name.charAt(0)}
                                  </span>
                                )}
                              </div>
                              <div className="flex-1 min-w-0">
                                <div className="text-xs sm:text-sm font-medium text-gray-900 truncate">
                                  {partnership.partner_name}
                                </div>
                                <div className="text-xs text-gray-500 truncate">
                                  {partnership.description}
                                </div>
                              </div>
                            </div>
                          ))}
                        </div>
                      </div>
                    )}
                  </div>
                </div>
              </div>
            </div>
          )}
        </div>
      </div>

      {/* Profile Picture Modal */}
      {showProfileModal && (
        <div className="fixed inset-0 z-50 overflow-y-auto">
          <div className="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div className="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" onClick={closeProfileModal} />
            <div className="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-2xl sm:w-full">
              <div className="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                <div className="flex items-center justify-between mb-6">
                  <h3 className="text-lg font-medium text-gray-900">
                    Edit Profile Picture
                  </h3>
                  <button
                    onClick={closeProfileModal}
                    className="text-gray-400 hover:text-gray-600"
                  >
                    <span className="sr-only">Close</span>
                    <X className="w-6 h-6" />
                  </button>
                </div>
                
                <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
                  {/* Left Column - Upload & Preview */}
                  <div className="space-y-4">
                    <div>
                      <label className="block text-sm font-medium text-gray-700 mb-3">
                        Upload Image
                      </label>
                      
                      {/* Drag & Drop Zone */}
                      <div 
                        onDragOver={handleModalDragOver}
                        onDragLeave={handleModalDragLeave}
                        onDrop={handleModalDrop}
                        className="border-2 border-dashed border-gray-300 rounded-lg p-6 text-center hover:border-gray-400 transition-colors cursor-pointer"
                        onClick={() => modalFileInputRef.current?.click()}
                      >
                        <input
                          ref={modalFileInputRef}
                          type="file"
                          accept="image/*"
                          onChange={handleModalFileSelect}
                          className="hidden"
                        />
                        
                        {!tempPreviewUrl ? (
                          <div>
                            <Upload className="w-12 h-12 text-gray-400 mx-auto mb-3" />
                            <p className="text-gray-600 mb-2">
                              <span className="font-medium">Click to upload</span> or drag and drop
                            </p>
                            <p className="text-sm text-gray-500">
                              Any image format - auto-optimized for performance
                            </p>
                          </div>
                        ) : (
                          <div className="text-center">
                            <p className="text-green-600 font-medium mb-2">Image Selected!</p>
                            <p className="text-sm text-gray-500">Click to change</p>
                          </div>
                        )}
                      </div>
                      
                      {/* Error Message */}
                      {tempImageError && (
                        <div className="text-sm text-red-600 flex items-center space-x-2">
                          <AlertCircle className="w-4 h-4" />
                          <span>{tempImageError}</span>
                        </div>
                      )}
                    </div>
                    
                    {/* Help Text */}
                    <div className="p-3 bg-green-50 rounded-lg border border-green-200">
                      <p className="text-xs text-green-700">
                        <strong>Auto-Optimization:</strong> Upload any image format and size. We'll automatically optimize it for sharp display and fast loading while maintaining quality.
                      </p>
                    </div>
                  </div>
                  
                  {/* Right Column - Image Editor */}
                  <div className="space-y-4">
                    <label className="block text-sm font-medium text-gray-700 mb-3">
                      Preview & Edit
                    </label>
                    
                    {tempPreviewUrl ? (
                      <div className="space-y-4">
                        {/* Image Preview */}
                        <div className="relative w-full aspect-square bg-gray-100 rounded-lg overflow-hidden border-2 border-gray-200">
                          <img 
                            ref={modalImageRef}
                            src={tempPreviewUrl} 
                            alt="Preview" 
                            className="w-full h-full object-cover cursor-move"
                            style={{
                              transform: `rotate(${tempImageRotation}deg) scale(${tempImageScale}) translate(${tempImageCrop.x}px, ${tempImageCrop.y}px)`,
                              transition: isTempDragging ? 'none' : 'transform 0.3s ease'
                            }}
                            onMouseDown={handleModalMouseDown}
                            onMouseMove={handleModalMouseMove}
                            onMouseUp={handleModalMouseUp}
                            onMouseLeave={handleModalMouseUp}
                            onTouchStart={handleModalTouchStart}
                            onTouchMove={handleModalTouchMove}
                            onTouchEnd={handleModalTouchEnd}
                            draggable={false}
                          />
                        </div>
                        
                        {/* Image Controls */}
                        <div className="flex items-center justify-center space-x-2 bg-gray-50 rounded-lg p-3">
                          <button
                            onClick={rotateTempImage}
                            className="p-2 text-gray-600 hover:text-gray-800 rounded-lg hover:bg-gray-200 transition-colors"
                            title="Rotate"
                          >
                            <RotateCcw className="w-5 h-5" />
                          </button>
                          <button
                            onClick={zoomOutTempImage}
                            className="p-2 text-gray-600 hover:text-gray-800 rounded-lg hover:bg-gray-200 transition-colors"
                            title="Zoom Out"
                          >
                            <ZoomOut className="w-5 h-5" />
                          </button>
                          <button
                            onClick={zoomInTempImage}
                            className="p-2 text-gray-600 hover:text-gray-800 rounded-lg hover:bg-gray-200 transition-colors"
                            title="Zoom In"
                          >
                            <ZoomIn className="w-5 h-5" />
                          </button>
                          <button
                            onClick={resetTempImage}
                            className="p-2 text-gray-600 hover:text-gray-800 rounded-lg hover:bg-gray-200 transition-colors"
                            title="Reset"
                          >
                            <RotateCcw className="w-5 h-5" />
                          </button>
                        </div>
                        
                        <p className="text-xs text-gray-500 text-center">
                          Drag the image to reposition, use controls to rotate and zoom
                        </p>
                      </div>
                    ) : (
                      <div className="w-full aspect-square bg-gray-100 rounded-lg flex items-center justify-center border-2 border-gray-200">
                        <div className="text-center">
                          <Camera className="w-16 h-16 text-gray-400 mx-auto mb-2" />
                          <p className="text-gray-500">Upload an image to preview</p>
                        </div>
                      </div>
                    )}
                  </div>
                </div>
                
                {/* Action Buttons */}
                <div className="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse mt-6">
                  <div className="flex flex-col sm:flex-row sm:items-center space-y-2 sm:space-y-0 sm:space-x-3">
                                         {profileData.avatar && (
                       <button
                         type="button"
                         onClick={removeProfilePhoto}
                         disabled={isLoading}
                         className="btn-outline text-red-600 border-red-300 hover:bg-red-50 w-full sm:w-auto disabled:opacity-50 disabled:cursor-not-allowed"
                       >
                         <Trash2 className="w-4 h-4 mr-2" />
                         {isLoading ? 'Removing...' : 'Remove Photo'}
                       </button>
                     )}
                    <button
                      type="button"
                      onClick={closeProfileModal}
                      className="btn-outline w-full sm:w-auto"
                    >
                      Cancel
                    </button>
                  </div>
                  <button 
                    onClick={saveProfileChangesFromModal}
                    disabled={!tempImageFile || isLoading}
                    className="btn-primary w-full sm:w-auto sm:ml-3 disabled:opacity-50 disabled:cursor-not-allowed"
                    title={!tempImageFile ? 'Please select an image first' : 'Save your changes'}
                  >
                    <Save className="w-4 h-4 mr-2" />
                    {isLoading ? 'Uploading...' : 'Save Changes'}
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>
      )}

      {/* Add Custom Link Modal */}
      {showAddLinkModal && (
        <div className="fixed inset-0 z-50 overflow-y-auto">
          <div className="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div className="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" onClick={() => setShowAddLinkModal(false)} />
            <div className="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
              <div className="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                <div className="flex items-center justify-between mb-4">
                  <h3 className="text-lg font-medium text-gray-900">
                    {editingLink ? 'Edit Custom Link' : 'Add Custom Link'}
                  </h3>
                  <button
                    onClick={() => {
                      setShowAddLinkModal(false)
                      setEditingLink(null)
                      setNewCustomLink({ title: '', url: '' })
                    }}
                    className="text-gray-400 hover:text-gray-600"
                  >
                    <span className="sr-only">Close</span>
                    <X className="w-6 h-6" />
                  </button>
                </div>
                
                <div className="space-y-4">
                  <div>
                    <label className="block text-sm font-medium text-gray-700 mb-1">
                      Link Title
                    </label>
                    <input
                      type="text"
                      value={newCustomLink.title}
                      onChange={(e) => setNewCustomLink(prev => ({ ...prev, title: e.target.value }))}
                      className="input-field"
                      placeholder="Enter link title"
                    />
                  </div>
                  
                  <div>
                    <label className="block text-sm font-medium text-gray-700 mb-1">
                      URL
                    </label>
                    <input
                      type="url"
                      value={newCustomLink.url}
                      onChange={(e) => setNewCustomLink(prev => ({ ...prev, url: e.target.value }))}
                      className="input-field"
                      placeholder="https://example.com"
                    />
                  </div>
                </div>
                
                <div className="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse mt-6">
                  <button 
                    onClick={editingLink ? updateCustomLink : addCustomLink}
                    className="btn-primary w-full sm:w-auto sm:ml-3"
                  >
                    {editingLink ? 'Update Link' : 'Add Link'}
                  </button>
                  <button
                    type="button"
                    onClick={() => {
                      setShowAddLinkModal(false)
                      setEditingLink(null)
                      setNewCustomLink({ title: '', url: '' })
                    }}
                    className="btn-outline w-full sm:w-auto mt-3 sm:mt-0"
                  >
                    Cancel
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>
      )}

      {/* Partnership Modal */}
      {showPartnershipModal && (
        <div className="fixed inset-0 z-50 overflow-y-auto">
          <div className="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div className="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" onClick={() => setShowPartnershipModal(false)} />
            <div className="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
              <div className="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                <div className="flex items-center justify-between mb-4">
                  <h3 className="text-lg font-medium text-gray-900">
                    {editingPartnership ? 'Edit Partnership' : 'Add New Partnership'}
                  </h3>
                  <button
                    onClick={() => setShowPartnershipModal(false)}
                    className="text-gray-400 hover:text-gray-600"
                  >
                    <X className="w-6 h-6" />
                  </button>
                </div>
                
                <div className="space-y-4">
                  <div>
                    <label className="block text-sm font-medium text-gray-700 mb-2">
                      Partner Name *
                    </label>
                    <input
                      type="text"
                      value={partnershipForm.partner_name}
                      onChange={(e) => setPartnershipForm(prev => ({ ...prev, partner_name: e.target.value }))}
                      className="input-field input-responsive"
                      placeholder="Enter partner company name"
                    />
                  </div>
                  
                  <div>
                    <label className="block text-sm font-medium text-gray-700 mb-2">
                      Partner Logo
                    </label>
                    <div className="flex items-center space-x-3">
                      <div className="flex-1">
                        <input
                          type="text"
                          value={partnershipForm.partner_logo}
                          onChange={(e) => setPartnershipForm(prev => ({ ...prev, partner_logo: e.target.value }))}
                          className="input-field input-responsive"
                          placeholder="e.g., TC for TechCorp or upload logo"
                          maxLength={3}
                        />
                      </div>
                      <button
                        type="button"
                        onClick={() => document.getElementById('partnership-logo-upload')?.click()}
                        className="btn-outline px-3 py-2 text-sm"
                      >
                        <Upload className="w-4 h-4 mr-1" />
                        Upload
                      </button>
                    </div>
                    <input
                      id="partnership-logo-upload"
                      type="file"
                      accept="image/*"
                      className="hidden"
                      onChange={(e) => {
                        const file = e.target.files?.[0]
                        if (file) {
                          // Handle logo upload
                          const reader = new FileReader()
                          reader.onload = (e) => {
                            setPartnershipForm(prev => ({ 
                              ...prev, 
                              partner_logo: e.target?.result as string 
                            }))
                          }
                          reader.readAsDataURL(file)
                        }
                      }}
                    />
                    {partnershipForm.partner_logo && partnershipForm.partner_logo.startsWith('data:image') && (
                      <div className="mt-2">
                        <img 
                          src={partnershipForm.partner_logo} 
                          alt="Partner Logo Preview" 
                          className="w-16 h-16 object-cover rounded-lg border border-gray-200"
                        />
                      </div>
                    )}
                  </div>
                  
                  <div>
                    <label className="block text-sm font-medium text-gray-700 mb-2">
                      Description *
                    </label>
                    <textarea
                      value={partnershipForm.description}
                      onChange={(e) => setPartnershipForm(prev => ({ ...prev, description: e.target.value }))}
                      rows={3}
                      className="input-field input-responsive"
                      placeholder="Describe the partnership or collaboration"
                    />
                  </div>
                  
                  <div>
                    <label className="block text-sm font-medium text-gray-700 mb-2">
                      Website URL
                    </label>
                    <input
                      type="url"
                      value={partnershipForm.website}
                      onChange={(e) => setPartnershipForm(prev => ({ ...prev, website: e.target.value }))}
                      className="input-field input-responsive"
                      placeholder="https://partner-website.com"
                    />
                  </div>
                  
                  <div className="grid grid-cols-2 gap-4">
                    <div>
                      <label className="block text-sm font-medium text-gray-700 mb-2">
                        Start Date
                      </label>
                      <input
                        type="date"
                        value={partnershipForm.start_date}
                        onChange={(e) => setPartnershipForm(prev => ({ ...prev, start_date: e.target.value }))}
                        className="input-field input-responsive"
                      />
                    </div>
                    
                    <div>
                      <label className="block text-sm font-medium text-gray-700 mb-2">
                        End Date
                      </label>
                      <input
                        type="date"
                        value={partnershipForm.end_date}
                        onChange={(e) => setPartnershipForm(prev => ({ ...prev, end_date: e.target.value }))}
                        className="input-field input-responsive"
                      />
                    </div>
                  </div>
                </div>
                
                <div className="flex justify-end space-x-3 mt-6">
                  <button
                    onClick={() => setShowPartnershipModal(false)}
                    className="btn-outline button-responsive"
                  >
                    Cancel
                  </button>
                  <button
                    onClick={handlePartnershipSubmit}
                    disabled={isLoading}
                    className="btn-primary button-responsive"
                  >
                    {isLoading ? 'Saving...' : (editingPartnership ? 'Update Partnership' : 'Add Partnership')}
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

export default Profile

