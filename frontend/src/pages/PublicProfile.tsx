import React, { useState, useEffect } from 'react';
import { useParams } from 'react-router-dom';
import { Smartphone, Link, Share2, Globe, Instagram, Twitter, Linkedin, Github, Facebook, Youtube, MessageCircle, Share, Mail, Phone } from 'lucide-react';
import { publicProfileAPI } from '../services/api';

interface SocialLink {
  id: number;
  platform: string;
  url: string;
  title: string;
  icon: string;
  detected_platform?: string;
}

interface Partnership {
  id: number;
  name: string;
  description: string;
  logo_url: string;
  website_url: string;
}

interface UserProfile {
  id: number;
  username: string;
  name: string;
  tagline: string;
  location: string;
  bio: string;
  website: string;
  profile_pic: string;
  social_links: SocialLink[];
  partnerships: Partnership[];
}

const PublicProfile: React.FC = () => {
  const { username } = useParams<{ username: string }>();
  const [profile, setProfile] = useState<UserProfile | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    const fetchProfile = async () => {
      if (!username) return;

      try {
        setLoading(true);
        console.log('PublicProfile component loaded with username:', username);
        
        const response = await publicProfileAPI.getPublicProfile(username);
        
        if (response.data.status === 'success') {
          setProfile(response.data.profile);
          console.log('Profile data loaded:', response.data.profile);
        } else {
          setError(response.data.message || 'Failed to load profile');
        }
      } catch (err: any) {
        console.error('Error fetching profile:', err);
        setError(err.response?.data?.message || 'Failed to load profile');
      } finally {
        setLoading(false);
      }
    };

    fetchProfile();
  }, [username]);

  if (loading) {
    return (
      <div className="min-h-screen bg-gray-100 flex items-center justify-center">
        <div className="text-center">
          <div className="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600 mx-auto mb-4"></div>
          <p className="text-gray-600">Loading profile...</p>
        </div>
      </div>
    );
  }

  if (error || !profile) {
    return (
      <div className="min-h-screen bg-gray-100 flex items-center justify-center">
        <div className="text-center">
          <p className="text-red-600 mb-4">Error: {error || 'Profile not found'}</p>
          <p className="text-gray-600">The profile you're looking for doesn't exist or is not available.</p>
        </div>
      </div>
    );
  }

  console.log('Profile photo path:', profile.profile_pic);
  console.log('Component loaded at:', new Date().toISOString());
  console.log('Cache busting timestamp:', Date.now());

  return (
    <div className="min-h-screen bg-gray-100 flex items-center justify-center p-4">
      <div className="w-full max-w-sm">
        {/* Mobile Phone Mockup */}
        <div className="w-80 h-[600px] bg-black rounded-[3rem] p-2 shadow-2xl">
          {/* Phone Frame */}
          <div className="w-full h-full bg-white rounded-[2.5rem] overflow-hidden relative">
            {/* Status Bar */}
            <div className="h-6 bg-black text-white text-xs flex items-center justify-between px-6">
              <span>9:41</span>
              <div className="flex items-center space-x-1">
                <div className="w-4 h-2 bg-white rounded-sm"></div>
                <div className="w-1 h-1 bg-white rounded-full"></div>
              </div>
            </div>
            
            {/* Content Area */}
            <div className="h-full pt-6 overflow-y-auto custom-scrollbar">
              {/* Profile Header */}
              <div className="text-center px-6 pb-6">
                                 {/* Profile Photo */}
                 <div className="w-20 h-20 mx-auto mb-4 rounded-full overflow-hidden border-4 border-gray-200">
                  {profile.profile_pic ? (
                    <img 
                      src={`http://localhost/linksphere/backend/serve_image.php?path=${encodeURIComponent(profile.profile_pic)}&t=${Date.now()}`}
                      alt={profile.name}
                      className="w-full h-full object-cover"
                      onError={(e) => {
                        console.error('Image failed to load:', e);
                        console.error('Failed image path:', profile.profile_pic);
                        const target = e.currentTarget as HTMLImageElement;
                        target.style.display = 'none';
                        const nextElement = target.nextElementSibling as HTMLElement;
                        if (nextElement) {
                          nextElement.style.display = 'flex';
                        }
                      }}
                      onLoad={() => {
                        console.log('Image loaded successfully:', profile.profile_pic);
                      }}
                    />
                  ) : null}
                  {/* Fallback Avatar */}
                  <div className="w-full h-full bg-gradient-to-br from-blue-500 to-purple-600 flex items-center justify-center text-white text-2xl font-bold" style={{ display: profile.profile_pic ? 'none' : 'flex' }}>
                    {profile.name.charAt(0).toUpperCase()}
                  </div>
                </div>
                
                {/* Profile Info */}
                <h1 className="text-xl font-bold text-gray-900 mb-1">{profile.name}</h1>
                <p className="text-sm text-gray-600 mb-2">@{profile.username}</p>
                {profile.tagline && (
                  <p className="text-sm text-gray-700 mb-2">{profile.tagline}</p>
                )}
                {profile.location && (
                  <p className="text-xs text-gray-500 mb-3">{profile.location}</p>
                )}
                {profile.bio && (
                  <p className="text-sm text-gray-600 leading-relaxed">{profile.bio}</p>
                )}
              </div>
              
              {/* Social Links */}
              {profile.social_links && profile.social_links.length > 0 && (
                <div className="px-6 mb-6">
                  <h2 className="text-lg font-semibold text-gray-900 mb-3 flex items-center justify-center gap-2">
                    <Link className="w-5 h-5 text-blue-600" />
                    Connect
                  </h2>
                  <div className="space-y-3">
                    {profile.social_links.map((link) => {
                      // Simple, direct styling based on title for immediate results
                      let buttonStyle = 'bg-gray-500';
                      let inlineStyle = {};
                      
                      const title = link.title.toLowerCase();
                      
                      // Direct title-based styling with brand logos
                      let brandIcon = null;
                      
                      if (title.includes('github')) {
                        buttonStyle = 'bg-black';
                        inlineStyle = { backgroundColor: '#000000' };
                        brandIcon = <Github className="w-5 h-5" />;
                      } else if (title.includes('instagram')) {
                        buttonStyle = 'bg-pink-500';
                        inlineStyle = { backgroundColor: '#ec4899' };
                        brandIcon = <Instagram className="w-5 h-5" />;
                      } else if (title.includes('twitter')) {
                        buttonStyle = 'bg-blue-400';
                        inlineStyle = { backgroundColor: '#60a5fa' };
                        brandIcon = <Twitter className="w-5 h-5" />;
                      } else if (title.includes('linkedin')) {
                        buttonStyle = 'bg-blue-700';
                        inlineStyle = { backgroundColor: '#1d4ed8' };
                        brandIcon = <Linkedin className="w-5 h-5" />;
                      } else if (title.includes('facebook')) {
                        buttonStyle = 'bg-blue-600';
                        inlineStyle = { backgroundColor: '#2563eb' };
                        brandIcon = <Facebook className="w-5 h-5" />;
                      } else if (title.includes('youtube')) {
                        buttonStyle = 'bg-red-600';
                        inlineStyle = { backgroundColor: '#dc2626' };
                        brandIcon = <Youtube className="w-5 h-5" />;
                      } else if (title.includes('tiktok')) {
                        buttonStyle = 'bg-black';
                        inlineStyle = { backgroundColor: '#000000' };
                        brandIcon = <MessageCircle className="w-5 h-5" />;
                      } else if (title.includes('snapchat')) {
                        buttonStyle = 'bg-yellow-400';
                        inlineStyle = { backgroundColor: '#fbbf24' };
                        brandIcon = <MessageCircle className="w-5 h-5" />;
                      } else if (title.includes('pinterest')) {
                        buttonStyle = 'bg-red-600';
                        inlineStyle = { backgroundColor: '#dc2626' };
                        brandIcon = <Share className="w-5 h-5" />;
                      } else if (title.includes('discord')) {
                        buttonStyle = 'bg-indigo-600';
                        inlineStyle = { backgroundColor: '#4f46e5' };
                        brandIcon = <MessageCircle className="w-5 h-5" />;
                      } else if (title.includes('reddit')) {
                        buttonStyle = 'bg-orange-500';
                        inlineStyle = { backgroundColor: '#f97316' };
                        brandIcon = <Share className="w-5 h-5" />;
                      } else if (title.includes('whatsapp')) {
                        buttonStyle = 'bg-green-500';
                        inlineStyle = { backgroundColor: '#22c55e' };
                        brandIcon = <MessageCircle className="w-5 h-5" />;
                      } else if (title.includes('telegram')) {
                        buttonStyle = 'bg-blue-500';
                        inlineStyle = { backgroundColor: '#3b82f6' };
                        brandIcon = <MessageCircle className="w-5 h-5" />;
                      } else if (title.includes('medium')) {
                        buttonStyle = 'bg-gray-900';
                        inlineStyle = { backgroundColor: '#111827' };
                        brandIcon = <Mail className="w-5 h-5" />;
                      } else if (title.includes('behance')) {
                        buttonStyle = 'bg-blue-600';
                        inlineStyle = { backgroundColor: '#2563eb' };
                        brandIcon = <Share className="w-5 h-5" />;
                      } else if (title.includes('dribbble')) {
                        buttonStyle = 'bg-pink-500';
                        inlineStyle = { backgroundColor: '#ec4899' };
                        brandIcon = <Share className="w-5 h-5" />;
                      } else {
                        buttonStyle = 'bg-gray-600';
                        inlineStyle = { backgroundColor: '#4b5563' };
                        brandIcon = <Link className="w-5 h-5" />;
                      }
                      
                      // Debug logging
                      console.log(`Social Link: ${link.title}`, {
                        title: link.title,
                        button_style: buttonStyle,
                        inline_style: inlineStyle
                      });
                      
                                              return (
                          <a
                            key={link.id}
                            href={link.url}
                            target="_blank"
                            rel="noopener noreferrer"
                            className={`block w-full py-3 px-4 rounded-lg text-white font-medium text-center transition-transform hover:scale-105 ${buttonStyle} border-2 border-white`}
                            style={inlineStyle}
                          >
                            <div className="flex items-center justify-center gap-2">
                              {brandIcon}
                              <span>{link.title}</span>
                            </div>
                          </a>
                        );
                    })}
                  </div>
                </div>
              )}
              
              {/* Partnerships */}
              {profile.partnerships && profile.partnerships.length > 0 && (
                <div className="px-6 mb-6">
                  <h2 className="text-lg font-semibold text-gray-900 mb-3 flex items-center justify-center gap-2">
                    <Share2 className="w-5 h-5 text-purple-600" />
                    Partnerships & Collaborations
                  </h2>
                  <div className="space-y-3">
                    {profile.partnerships.map((partnership) => (
                      <div key={partnership.id} className="bg-white border border-gray-200 rounded-lg p-4">
                        <div className="flex items-center space-x-3">
                          {partnership.logo_url && (
                            <img 
                              src={partnership.logo_url} 
                              alt={partnership.name}
                              className="w-10 h-10 rounded-full object-cover"
                            />
                          )}
                          <div className="flex-1">
                            <h3 className="font-medium text-gray-900">{partnership.name}</h3>
                            <p className="text-sm text-gray-600">{partnership.description}</p>
                          </div>
                        </div>
                      </div>
                    ))}
                  </div>
                </div>
              )}
            </div>
            
            {/* Home Indicator */}
            <div className="absolute bottom-2 left-1/2 transform -translate-x-1/2">
              <div className="w-32 h-1 bg-gray-400 rounded-full"></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
};

export default PublicProfile;
