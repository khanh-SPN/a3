-- CommunityLink Database Schema and Sample Data
-- This file contains all table creation statements and sample data
-- Created for FIT2104 Assignment 3

-- Create database (if it doesn't exist)
CREATE DATABASE IF NOT EXISTS communitylink;
USE communitylink;

-- Organisations table for partner organizations
CREATE TABLE organisations (
    organisation_id INT AUTO_INCREMENT PRIMARY KEY,
    org_name VARCHAR(100) NOT NULL,
    contact_person_full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Volunteers table for volunteer management
CREATE TABLE volunteers (
    volunteer_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    skills TEXT NOT NULL,
    profile_picture VARCHAR(255) NOT NULL,
    status ENUM('inactive', 'active') NOT NULL DEFAULT 'inactive',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Users table for system access
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'volunteer') NOT NULL DEFAULT 'volunteer',
    volunteer_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (volunteer_id) REFERENCES volunteers(volunteer_id) ON DELETE CASCADE
);

-- Events table for community events
CREATE TABLE events (
    event_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    location VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    date DATE NOT NULL,
    organisation_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (organisation_id) REFERENCES organisations(organisation_id) ON DELETE SET NULL
);

-- Volunteer_Event junction table for many-to-many relationship
CREATE TABLE volunteer_event (
    event_id INT,
    volunteer_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (event_id, volunteer_id),
    FOREIGN KEY (event_id) REFERENCES events(event_id) ON DELETE CASCADE,
    FOREIGN KEY (volunteer_id) REFERENCES volunteers(volunteer_id) ON DELETE CASCADE
);

-- Contact messages table for storing contact form submissions
CREATE TABLE contact_messages (
    message_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    message TEXT NOT NULL,
    is_replied BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Volunteer signups table for public volunteer registrations
CREATE TABLE volunteer_signups (
    signup_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    skills TEXT NOT NULL,
    interests TEXT,
    message TEXT,
    profile_picture VARCHAR(255) NOT NULL,
    status ENUM('pending', 'hired', 'declined') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert sample data

-- Users table - Amy is the admin user
-- Password: AmyTan123 (hashed using PHP password_hash function)
INSERT INTO users (username, password, role) VALUES 
('AmyTan', '$2y$12$pS.1QtYTcqPdb.j541h.8OL1iCe5Fe5Evjia.c9Dv0Lsp2YNO/Goq', 'admin');

-- Sample organisations
INSERT INTO organisations (org_name, contact_person_full_name, email, phone) VALUES
('Local Community Center', 'Sarah Johnson', 'sarah.johnson@communitycenter.org', '0412 345 678'),
('Green Earth Initiative', 'Michael Chen', 'michael.chen@greenearth.org', '0423 456 789'),
('Arts & Culture Society', 'Emma Wilson', 'emma.wilson@artsculture.org', '0434 567 890'),
('Youth Development Foundation', 'David Brown', 'david.brown@youthdev.org', '0445 678 901'),
('Senior Citizens Club', 'Margaret Davis', 'margaret.davis@seniors.org', '0456 789 012'),
('Sports & Recreation Club', 'James Miller', 'james.miller@sports.org', '0467 890 123'),
('Environmental Protection Group', 'Lisa Anderson', 'lisa.anderson@envprotect.org', '0478 901 234'),
('Education Support Network', 'Robert Taylor', 'robert.taylor@edusupport.org', '0489 012 345'),
('Health & Wellness Association', 'Jennifer White', 'jennifer.white@healthwell.org', '0490 123 456'),
('Business Development Council', 'Thomas Garcia', 'thomas.garcia@business.org', '0401 234 567'),
('Cultural Heritage Society', 'Amanda Rodriguez', 'amanda.rodriguez@heritage.org', '0412 345 678'),
('Technology Innovation Hub', 'Christopher Lee', 'christopher.lee@techhub.org', '0423 456 789');

-- Sample events (using future dates so they don't cause validation issues)
INSERT INTO events (title, location, description, date, organisation_id) VALUES
('Spring Community Market', 'Central Park', 'Join us for our annual spring market featuring local vendors, food stalls, and live entertainment. A perfect day out for the whole family with activities for children and adults alike.', '2025-03-15', 1),
('Environmental Workshop', 'Green Earth Center', 'Learn about sustainable living practices, composting, and eco-friendly home solutions. Hands-on activities and take-home materials provided.', '2025-03-20', 2),
('Art Exhibition Opening', 'City Gallery', 'Opening night of our local artists showcase featuring paintings, sculptures, and digital art. Refreshments provided, meet the artists.', '2025-03-25', 3),
('Youth Leadership Seminar', 'Community Hall', 'Interactive workshop for young people aged 16-25 focusing on leadership skills, public speaking, and community engagement.', '2025-04-01', 4),
('Senior Fitness Class', 'Senior Center', 'Low-impact exercise class designed for seniors, including stretching, balance exercises, and gentle aerobics. All fitness levels welcome.', '2025-04-05', 5),
('Sports Tournament', 'Sports Complex', 'Annual community sports tournament featuring soccer, basketball, and volleyball. Teams and individual players welcome to register.', '2025-04-10', 6),
('Tree Planting Day', 'Riverside Park', 'Community tree planting event to improve our local environment. Tools and saplings provided, suitable for all ages.', '2025-04-15', 7),
('Parenting Workshop', 'Education Center', 'Support group and workshop for parents covering topics like positive discipline, communication, and stress management.', '2025-04-20', 8),
('Health Fair', 'Community Center', 'Free health screenings, nutrition advice, and wellness information from local health professionals.', '2025-04-25', 9),
('Business Networking Event', 'Conference Center', 'Networking opportunity for local business owners and entrepreneurs. Includes keynote speaker and refreshments.', '2025-05-01', 10),
('Cultural Festival', 'Town Square', 'Celebration of our diverse community with traditional music, dance, food, and cultural displays from around the world.', '2025-05-05', 11),
('Tech Innovation Showcase', 'Innovation Hub', 'Showcase of local technology startups and innovative projects. Demonstrations, presentations, and networking opportunities.', '2025-05-10', 12);

-- Sample volunteers
INSERT INTO volunteers (full_name, email, phone, skills, profile_picture, status) VALUES
('Alice Thompson', 'alice.thompson@email.com', '0411 111 111', 'Event planning, Customer service, First aid', 'alice_thompson.jpg', 'active'),
('Bob Martinez', 'bob.martinez@email.com', '0412 222 222', 'Marketing, Social media, Photography', 'bob_martinez.jpg', 'active'),
('Carol Williams', 'carol.williams@email.com', '0413 333 333', 'Teaching, Childcare, Arts and crafts', 'carol_williams.jpg', 'active'),
('Daniel Kim', 'daniel.kim@email.com', '0414 444 444', 'IT support, Website design, Data analysis', 'daniel_kim.jpg', 'active'),
('Eva Rodriguez', 'eva.rodriguez@email.com', '0415 555 555', 'Spanish translation, Event coordination, Fundraising', 'eva_rodriguez.jpg', 'inactive'),
('Frank Johnson', 'frank.johnson@email.com', '0416 666 666', 'Sports coaching, First aid, Team building', 'frank_johnson.jpg', 'active'),
('Grace Lee', 'grace.lee@email.com', '0417 777 777', 'Graphic design, Social media, Content creation', 'grace_lee.jpg', 'active'),
('Henry Chen', 'henry.chen@email.com', '0418 888 888', 'Accounting, Financial planning, Budget management', 'henry_chen.jpg', 'active'),
('Iris Patel', 'iris.patel@email.com', '0419 999 999', 'Hindi translation, Cultural events, Community outreach', 'iris_patel.jpg', 'inactive'),
('Jack Wilson', 'jack.wilson@email.com', '0420 000 000', 'Construction, Handyman work, Safety training', 'jack_wilson.jpg', 'active'),
('Kate Anderson', 'kate.anderson@email.com', '0421 111 222', 'Nursing, Health education, Patient care', 'kate_anderson.jpg', 'active'),
('Liam O\'Connor', 'liam.oconnor@email.com', '0422 222 333', 'Music, Sound engineering, Performance', 'liam_oconnor.jpg', 'active'),
('Maya Singh', 'maya.singh@email.com', '0423 333 444', 'Yoga instruction, Meditation, Wellness coaching', 'maya_singh.jpg', 'active'),
('Noah Brown', 'noah.brown@email.com', '0424 444 555', 'Carpentry, Woodworking, Tool maintenance', 'noah_brown.jpg', 'inactive'),
('Olivia Davis', 'olivia.davis@email.com', '0425 555 666', 'Public speaking, Leadership training, Mentoring', 'olivia_davis.jpg', 'active');

-- Sample volunteer-event assignments
INSERT INTO volunteer_event (event_id, volunteer_id) VALUES
(1, 1), (1, 2), (1, 3),
(2, 4), (2, 5), (2, 6),
(3, 7), (3, 8), (3, 9),
(4, 10), (4, 11), (4, 12),
(5, 13), (5, 14), (5, 15),
(6, 1), (6, 6), (6, 10),
(7, 2), (7, 4), (7, 8),
(8, 3), (8, 7), (8, 11),
(9, 5), (9, 9), (9, 13),
(10, 12), (10, 14), (10, 15),
(11, 1), (11, 3), (11, 5),
(12, 2), (12, 4), (12, 6);

-- Sample contact messages
INSERT INTO contact_messages (name, email, phone, message, is_replied) VALUES
('John Smith', 'john.smith@email.com', '0401 234 567', 'I would like to volunteer for the upcoming community market. I have experience in event management and would love to help out.', FALSE),
('Mary Johnson', 'mary.johnson@email.com', '0402 345 678', 'I am interested in learning more about volunteer opportunities for teenagers. My daughter is 16 and looking to get involved in community service.', FALSE),
('Peter Brown', 'peter.brown@email.com', '0403 456 789', 'I would like to know if there are any upcoming workshops on sustainable living. I am passionate about environmental conservation.', FALSE),
('Lisa Davis', 'lisa.davis@email.com', '0404 567 890', 'I am a local business owner and would like to participate in the business networking event. Please send me more information about registration.', FALSE),
('David Wilson', 'david.wilson@email.com', '0405 678 901', 'I have some questions about the youth leadership seminar. What age groups are eligible and what is the cost to attend?', FALSE),
('Sarah Miller', 'sarah.miller@email.com', '0406 789 012', 'I would like to volunteer for the health fair. I am a registered nurse and can help with health screenings.', FALSE),
('Michael Garcia', 'michael.garcia@email.com', '0407 890 123', 'I am interested in sponsoring one of your events. Could you please provide information about sponsorship opportunities?', FALSE),
('Emma Taylor', 'emma.taylor@email.com', '0408 901 234', 'I would like to know more about the cultural festival. Are there opportunities for local performers to participate?', FALSE),
('James Anderson', 'james.anderson@email.com', '0409 012 345', 'I am looking for volunteer opportunities in the arts and culture sector. Do you have any positions available?', FALSE),
('Jennifer Lee', 'jennifer.lee@email.com', '0410 123 456', 'I would like to donate some art supplies for your workshops. Who should I contact to arrange this?', FALSE);

-- Sample volunteer signups
INSERT INTO volunteer_signups (full_name, email, phone, skills, interests, message, profile_picture, status) VALUES
('Alex Thompson', 'alex.thompson@email.com', '0409 012 345', 'Event coordination, Social media marketing', 'Community events, Environmental causes', 'I am passionate about community service and would love to volunteer for local events. I have experience in event planning and social media.', 'alex_thompson_signup.jpg', 'pending'),
('Sam Johnson', 'sam.johnson@email.com', '0410 123 456', 'Teaching, Public speaking, Leadership', 'Youth development, Education', 'I am a teacher with 5 years of experience and would like to volunteer for youth programs and educational workshops.', 'sam_johnson_signup.jpg', 'pending'),
('Jordan Lee', 'jordan.lee@email.com', '0411 234 567', 'Graphic design, Photography, Social media', 'Arts and culture, Marketing', 'I am a creative professional looking to contribute my design and photography skills to community events and cultural programs.', 'jordan_lee_signup.jpg', 'pending'),
('Casey Brown', 'casey.brown@email.com', '0412 345 678', 'First aid, Sports coaching, Team building', 'Health and wellness, Sports', 'I am a certified first aid instructor and sports coach interested in volunteering for health fairs and sports events.', 'casey_brown_signup.jpg', 'pending'),
('Taylor Wilson', 'taylor.wilson@email.com', '0413 456 789', 'Translation (Spanish), Cultural events, Community outreach', 'Cultural diversity, Language support', 'I am bilingual in English and Spanish and would like to help with cultural events and provide language support for diverse communities.', 'taylor_wilson_signup.jpg', 'pending'),
('Morgan Davis', 'morgan.davis@email.com', '0414 567 890', 'IT support, Website development, Data analysis', 'Technology, Innovation', 'I am a software developer interested in volunteering for tech events and helping organizations with their digital needs.', 'morgan_davis_signup.jpg', 'pending'),
('Riley Garcia', 'riley.garcia@email.com', '0415 678 901', 'Music, Sound engineering, Performance', 'Arts and entertainment, Music education', 'I am a musician and sound engineer looking to volunteer for cultural events and music programs.', 'riley_garcia_signup.jpg', 'pending'),
('Quinn Martinez', 'quinn.martinez@email.com', '0416 789 012', 'Cooking, Food safety, Event planning', 'Food and hospitality, Community events', 'I am a chef with food safety certification interested in volunteering for community markets and food-related events.', 'quinn_martinez_signup.jpg', 'pending'),
('Avery Taylor', 'avery.taylor@email.com', '0417 890 123', 'Nursing, Health education, Patient care', 'Healthcare, Wellness', 'I am a registered nurse interested in volunteering for health fairs and wellness programs.', 'avery_taylor_signup.jpg', 'pending'),
('Blake Anderson', 'blake.anderson@email.com', '0418 901 234', 'Construction, Handyman work, Safety training', 'Infrastructure, Community development', 'I am a construction worker with safety training interested in volunteering for community improvement projects.', 'blake_anderson_signup.jpg', 'pending');
