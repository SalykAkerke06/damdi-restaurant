-- Бір рет орындаңыз: бұрыннан орнатылған Дәмді базасына алдын ала тапсырыс өрісін қосады.
ALTER TABLE reservations ADD COLUMN preorder_details TEXT NULL AFTER comment;
